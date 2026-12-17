<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => 'No se pudo autenticar con Google. Intenta de nuevo.',
            ]);
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user) {
            if (empty($user->google_id)) {
                $user->update(['google_id' => $googleUser->getId()]);
            }

            Auth::login($user, true);

            return redirect()->route('dashboard');
        }

        // Usuario nuevo: autocreación de empresa con 1 mes gratis
        $user = DB::transaction(function () use ($googleUser) {
            $company = Company::create([
                'name' => 'Empresa de ' . $googleUser->getName(),
                'visual_id' => 'EMP-' . strtoupper(Str::random(6)),
                'country' => 'México',
                'timezone' => 'America/Cancun',
                'billing_plan' => 'trial',
                'trial_ends_at' => now()->addMonth(),
                'max_employees' => 10,
                'is_active' => true,
            ]);

            $user = User::create([
                'company_id' => $company->id,
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => Hash::make(Str::random(24)),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $user->assignRole('Admin Empresa');

            return $user;
        });

        Auth::login($user, true);

        return redirect()
            ->route('company.dashboard')
            ->with('status', '¡Bienvenido! Tu empresa fue creada con 1 mes gratis. Sube tu CSF para actualizar tus datos fiscales.');
    }
}