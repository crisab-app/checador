<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmployeeLoginController extends Controller
{
    public function create(): View
    {
        return view('auth.employee-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_code' => ['required', 'string', 'max:20'],
            'rfc' => ['required', 'string', 'min:12', 'max:13'],
            'pin' => ['required', 'string', 'max:10'],
        ], [
            'company_code.required' => 'Ingresa el código de tu empresa.',
            'rfc.required' => 'Ingresa tu RFC.',
            'rfc.min' => 'El RFC debe tener 12 o 13 caracteres.',
            'pin.required' => 'Ingresa tu PIN de acceso.',
        ]);

        // Normalización: mayúsculas y sin espacios
        $companyCode = strtoupper(trim($validated['company_code']));
        $rfc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $validated['rfc']));
        $pin = trim($validated['pin']);

        // Protección contra fuerza bruta (máx. 5 intentos por minuto)
        $throttleKey = Str::lower("emp-login|{$companyCode}|{$rfc}|{$request->ip()}");
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('company_code', 'rfc'))
                ->withErrors(['pin' => "Demasiados intentos. Intenta de nuevo en {$seconds} segundos."]);
        }

        // Buscar por visual_id (ej. EMP-U5ZJLL) o por company_code personalizado
        $company = Company::where(function ($query) use ($companyCode) {
            $query->where('visual_id', $companyCode)
                ->orWhere('company_code', $companyCode);
        })->first();

        if (!$company || !$company->is_active) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput($request->only('company_code', 'rfc'))
                ->withErrors(['company_code' => 'Código de empresa inválido o cuenta suspendida.']);
        }

        $employee = User::where('company_id', $company->id)
            ->where('rfc', $rfc)
            ->where('is_active', true)
            ->role('Empleado')
            ->first();

        if (!$employee || (string) $employee->pin !== $pin) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput($request->only('company_code', 'rfc'))
                ->withErrors(['pin' => 'RFC o PIN incorrectos.']);
        }

        RateLimiter::clear($throttleKey);

        // Remember = true para mantener la sesión abierta en la PWA del celular
        Auth::login($employee, true);
        $request->session()->regenerate();

        return redirect()->intended(route('employee.checkin.index'));
    }
}