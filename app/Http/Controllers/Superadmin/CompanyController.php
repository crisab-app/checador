<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Services\CsfParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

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
            ->map(fn ($rfc) => $this->normalizeRfc($rfc))
            ->filter()
            ->countBy()
            ->filter(fn ($count) => $count > 1);

        return view('superadmin.companies.index', compact('companies', 'duplicateRfcs'));
    }

    public function create(): View
    {
        return view('superadmin.companies.create');
    }

    public function parseCsf(Request $request, CsfParserService $parser): JsonResponse
    {
        $request->validate([
            'csf_pdf' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'csf_pdf.required' => 'Selecciona un archivo PDF de la Constancia de Situación Fiscal.',
            'csf_pdf.mimes' => 'El archivo debe estar en formato PDF.',
            'csf_pdf.max' => 'El PDF no debe superar los 5 MB.',
        ]);

        try {
            $data = $parser->parse($request->file('csf_pdf')->getRealPath());

            $normalizedRfc = isset($data['rfc']) ? $this->normalizeRfc($data['rfc']) : '';
            $existingRfcCount = 0;

            if ($normalizedRfc !== '') {
                $existingRfcCount = Company::whereNotNull('rfc')
                    ->where('rfc', '!=', '')
                    ->pluck('rfc')
                    ->map(fn ($rfc) => $this->normalizeRfc($rfc))
                    ->filter(fn ($rfc) => $rfc === $normalizedRfc)
                    ->count();
            }

            return response()->json([
                'success' => true,
                'data' => $data,
                'existing_rfc_count' => $existingRfcCount,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo leer el PDF. Verifica que sea una Constancia de Situación Fiscal oficial del SAT.',
            ], 422);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $rawRfc = trim((string) $request->input('rfc', ''));
        $rawStatus = trim((string) $request->input('capital_regime', ''));

        $request->merge([
            'rfc' => $rawRfc !== '' ? mb_strtoupper($rawRfc, 'UTF-8') : null,
            'capital_regime' => $rawStatus !== '' ? mb_strtoupper($rawStatus, 'UTF-8') : null,
        ]);

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:100'],
            'timezone' => ['required', 'string', 'max:64'],
            'billing_plan' => ['required', 'in:trial,basic,pro'],
            'max_employees' => ['required', 'integer', 'min:1', 'max:10000'],
            // Datos fiscales opcionales (precargables desde CSF)
            'csf_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'rfc' => ['nullable', 'string', 'max:13'],
            'id_cif' => ['nullable', 'string', 'max:30'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'capital_regime' => ['nullable', 'string', 'max:50'],
            'tax_regime' => ['nullable', 'string', 'max:10'],
            'postal_code' => ['nullable', 'digits:5'],
            'cfdi_use' => ['nullable', 'string', 'max:10'],
            'fiscal_address' => ['nullable', 'string', 'max:500'],
            // Datos del Administrador de Empresa
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8'],
        ], [
            'csf_pdf.mimes' => 'La Constancia de Situación Fiscal debe estar en formato PDF.',
            'csf_pdf.max' => 'El PDF no debe superar los 5 MB.',
            'postal_code.digits' => 'El código postal fiscal debe tener exactamente 5 dígitos.',
        ]);

        $csfPath = null;

        try {
            if ($request->hasFile('csf_pdf')) {
                $csfPath = $request->file('csf_pdf')->store('csf', 'local');
            }

            DB::transaction(function () use ($validated, $csfPath) {
                $company = Company::create([
                    'name' => $validated['company_name'],
                    'visual_id' => 'EMP-' . strtoupper(Str::random(6)),
                    'phone' => $validated['phone'] ?? null,
                    'country' => $validated['country'],
                    'timezone' => $validated['timezone'],
                    'billing_plan' => $validated['billing_plan'],
                    'max_employees' => $validated['max_employees'],
                    'is_active' => true,
                    'rfc' => $validated['rfc'] ?? null,
                    'id_cif' => $validated['id_cif'] ?? null,
                    'legal_name' => $validated['legal_name'] ?? null,
                    'capital_regime' => $validated['capital_regime'] ?? null,
                    'tax_regime' => $validated['tax_regime'] ?? null,
                    'postal_code' => $validated['postal_code'] ?? null,
                    'cfdi_use' => $validated['cfdi_use'] ?? (!empty($validated['rfc']) ? 'G03' : null),
                    'fiscal_address' => $validated['fiscal_address'] ?? null,
                    'csf_path' => $csfPath,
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
        } catch (\Throwable $e) {
            if ($csfPath) {
                Storage::disk('local')->delete($csfPath);
            }
            throw $e;
        }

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

    private function normalizeRfc(?string $rfc): string
    {
        return (string) preg_replace(
            '/[^A-Z0-9Ñ&]/u',
            '',
            mb_strtoupper(trim((string) $rfc), 'UTF-8')
        );
    }
    public function edit(Company $company): View
{
    $admin = $company->users()->role('Admin Empresa')->first();

    return view('superadmin.companies.edit', compact('company', 'admin'));
}

public function update(Request $request, Company $company): RedirectResponse
{
    $admin = $company->users()->role('Admin Empresa')->first();

    $rawRfc = trim((string) $request->input('rfc', ''));
    $rawStatus = trim((string) $request->input('capital_regime', ''));

    $request->merge([
        'rfc' => $rawRfc !== '' ? mb_strtoupper($rawRfc, 'UTF-8') : null,
        'capital_regime' => $rawStatus !== '' ? mb_strtoupper($rawStatus, 'UTF-8') : null,
    ]);

    $rules = [
        'company_name' => ['required', 'string', 'max:255'],
        'phone' => ['nullable', 'string', 'max:20'],
        'country' => ['required', 'string', 'max:100'],
        'timezone' => ['required', 'string', 'max:64'],
        'billing_plan' => ['required', 'in:trial,basic,pro'],
        'max_employees' => ['required', 'integer', 'min:1', 'max:10000'],
        'csf_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        'rfc' => ['nullable', 'string', 'max:13'],
        'id_cif' => ['nullable', 'string', 'max:30'],
        'legal_name' => ['nullable', 'string', 'max:255'],
        'capital_regime' => ['nullable', 'string', 'max:50'],
        'tax_regime' => ['nullable', 'string', 'max:10'],
        'postal_code' => ['nullable', 'digits:5'],
        'cfdi_use' => ['nullable', 'string', 'max:10'],
        'fiscal_address' => ['nullable', 'string', 'max:500'],
    ];

    if ($admin) {
        $rules['admin_name'] = ['required', 'string', 'max:255'];
        $rules['admin_email'] = [
            'required',
            'email',
            'max:255',
            Rule::unique('users', 'email')->ignore($admin->id),
        ];
    }

    $validated = $request->validate($rules, [
        'postal_code.digits' => 'El código postal fiscal debe tener exactamente 5 dígitos.',
    ]);

    $newCsfPath = null;
    $oldCsfPath = $company->csf_path;

    try {
        if ($request->hasFile('csf_pdf')) {
            $newCsfPath = $request->file('csf_pdf')->store('csf', 'local');
        }

        DB::transaction(function () use ($company, $admin, $validated, $newCsfPath) {
            $company->update([
                'name' => $validated['company_name'],
                'phone' => $validated['phone'] ?? null,
                'country' => $validated['country'],
                'timezone' => $validated['timezone'],
                'billing_plan' => $validated['billing_plan'],
                'max_employees' => $validated['max_employees'],
                'rfc' => $validated['rfc'] ?? null,
                'id_cif' => $validated['id_cif'] ?? null,
                'legal_name' => $validated['legal_name'] ?? null,
                'capital_regime' => $validated['capital_regime'] ?? null,
                'tax_regime' => $validated['tax_regime'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'cfdi_use' => $validated['cfdi_use'] ?? null,
                'fiscal_address' => $validated['fiscal_address'] ?? null,
                'csf_path' => $newCsfPath ?? $company->csf_path,
            ]);

            if ($admin) {
                $emailChanged = mb_strtolower($admin->email, 'UTF-8') !== mb_strtolower($validated['admin_email'], 'UTF-8');

                $admin->update([
                    'name' => $validated['admin_name'],
                    'email' => $validated['admin_email'],
                    // Si cambia el correo, desvincula google_id previo para evitar accesos cruzados
                    'google_id' => $emailChanged ? null : $admin->google_id,
                ]);
            }
        });

        if ($newCsfPath && $oldCsfPath && $oldCsfPath !== $newCsfPath) {
            Storage::disk('local')->delete($oldCsfPath);
        }
    } catch (\Throwable $e) {
        if ($newCsfPath) {
            Storage::disk('local')->delete($newCsfPath);
        }
        throw $e;
    }

    return redirect()
        ->route('superadmin.companies.edit', $company)
        ->with('status', 'Datos de la empresa actualizados correctamente.');
}

public function resetAdminPassword(Request $request, Company $company): RedirectResponse
{
    $admin = $company->users()->role('Admin Empresa')->first();

    if (!$admin) {
        return back()->withErrors(['admin_password' => 'Esta empresa no tiene un usuario Admin Empresa asignado.']);
    }

    $action = $request->input('action', 'manual');

    if ($action === 'send_link') {
        $status = Password::broker()->sendResetLink(['email' => $admin->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', "Enlace de restablecimiento enviado a {$admin->email}.");
        }

        return back()->withErrors([
            'admin_password' => 'No se pudo enviar el correo de recuperación. Verifica las variables MAIL_* en Coolify.',
        ]);
    }

    $validated = $request->validate([
        'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
    ], [
        'admin_password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
        'admin_password.confirmed' => 'La confirmación de contraseña no coincide.',
    ]);

    $admin->update([
        'password' => Hash::make($validated['admin_password']),
        'remember_token' => Str::random(60),
    ]);

    return back()->with('status', "Contraseña actualizada correctamente para {$admin->email}.");
}
}