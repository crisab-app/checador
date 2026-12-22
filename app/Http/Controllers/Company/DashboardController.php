<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Services\CsfParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $company = Auth::user()->company;

        $activeEmployeesCount = $company->users()
            ->where('is_active', true)
            ->role('Empleado')
            ->count();

        $branchesCount = $company->branches()->count();

        return view('company.dashboard', compact('company', 'activeEmployeesCount', 'branchesCount'));
    }

    public function parseCsf(Request $request, CsfParserService $parser): JsonResponse
    {
        $request->validate([
            'csf_pdf' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'csf_pdf.required' => 'Selecciona un archivo PDF de tu Constancia de Situación Fiscal.',
            'csf_pdf.mimes' => 'El archivo debe estar en formato PDF.',
            'csf_pdf.max' => 'El PDF no debe superar los 5 MB.',
        ]);

        try {
            $file = $request->file('csf_pdf');
            $company = Auth::user()->company;

            // Parsear antes de almacenar para no sobrescribir csf_path si el PDF falla
            $data = $parser->parse($file->getRealPath());

            $path = $file->store('csf', 'local');
            $company->update(['csf_path' => $path]);

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo leer el PDF. Verifica que sea una Constancia de Situación Fiscal oficial del SAT.',
            ], 422);
        }
    }

    public function updateFiscal(Request $request): RedirectResponse
    {
        $request->merge([
            'rfc' => mb_strtoupper(trim((string) $request->input('rfc')), 'UTF-8'),
            'capital_regime' => mb_strtoupper(trim((string) $request->input('capital_regime')), 'UTF-8'),
        ]);

        $validated = $request->validate([
            'rfc' => ['required', 'string', 'max:13'],
            'id_cif' => ['nullable', 'string', 'max:30'],
            'legal_name' => ['required', 'string', 'max:255'],
            'capital_regime' => ['required', 'in:ACTIVO'],
            'tax_regime' => ['required', 'string', 'max:10'],
            'postal_code' => ['required', 'digits:5'],
            'cfdi_use' => ['required', 'string', 'max:10'],
            'fiscal_address' => ['required', 'string', 'max:500'],
        ], [
            'capital_regime.required' => 'Sube tu Constancia de Situación Fiscal para validar el estatus ACTIVO en el SAT.',
            'capital_regime.in' => 'Tu Constancia de Situación Fiscal debe tener estatus ACTIVO en el SAT para poder facturar.',
            'tax_regime.required' => 'Selecciona un régimen fiscal válido.',
            'postal_code.digits' => 'El código postal fiscal debe tener exactamente 5 dígitos.',
        ]);

        $company = Auth::user()->company;
        $company->update($validated);

        return back()
            ->with('status', 'Datos fiscales guardados correctamente.')
            ->with('fiscal_status', 'Datos fiscales guardados correctamente.');
    }
}