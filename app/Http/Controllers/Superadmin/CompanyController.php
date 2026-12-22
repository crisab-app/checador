<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(): View
    {
        $companies = Company::withCount(['users', 'branches'])
            ->latest()
            ->paginate(15);

        $duplicateRfcs = Company::whereNotNull('rfc')
            ->where('rfc', '!=', '')
            ->pluck('rfc')
            ->map(fn ($rfc) => preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $rfc)))
            ->filter()
            ->countBy()
            ->filter(fn ($count) => $count > 1);

        return view('superadmin.companies.index', compact('companies', 'duplicateRfcs'));
    }

    public function create(): View
    {
        return view('superadmin.companies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'string', 'max:64'],
            'billing_plan' => ['required', 'in:trial,basic,pro'],
            'max_employees' => ['required', 'integer', 'min:1', 'max:10000'],
            // Datos del Administrador de Empresa
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($validated) {
            $company = Company::create([
                'name' => $validated['company_name'],
                'visual_id' => 'EMP-' . strtoupper(Str::random(6)),
                'phone' => $validated['phone'] ?? null,
                'country' => $validated['country'],
                'timezone' => $validated['timezone'],
                'billing_plan' => $validated['billing_plan'],
                'max_employees' => $validated['max_employees'],
                'is_active' => true,
            ]);

            $admin = User::create([
                'company_id' => $company->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $admin->assignRole('Admin Empresa');
        });

        return redirect()
            ->route('superadmin.companies.index')
            ->with('status', 'Empresa y administrador creados correctamente.');
    }

    public function toggleStatus(Company $company): RedirectResponse
    {
        $company->update(['is_active' => !$company->is_active]);

        $estado = $company->is_active ? 'activada' : 'suspendida';

        return back()->with('status', "Empresa {$company->name} {$estado}.");
    }
}