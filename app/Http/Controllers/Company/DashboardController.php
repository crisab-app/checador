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
        $branchesCount = $company->branches()->count();
        $employeesCount = $company->users()->role('Empleado')->count();

        return view('company.dashboard', compact('company', 'branchesCount', 'employeesCount'));
    }

    public function parseCsf(Request $request, CsfParserService $parser): JsonResponse
    {
        $request->validate([
            'csf_pdf' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        try {
            $data = $parser->parse($request->file('csf_pdf')->getRealPath());

            return response()->json([
                'ok' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo leer el PDF. Verifica que sea una Constancia de Situación Fiscal original del SAT.',
            ], 422);
        }
    }

    public function updateFiscal(Request $request): RedirectResponse
    {
        $company = Auth::user()->company;

        $validated = $request->validate([
            'rfc' => ['required', 'string', 'min:12', 'max:13'],
            'legal_name' => ['required', 'string', 'max:255'],
            'capital_regime' => ['nullable', 'string', 'max:255'],
            'tax_regime' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:10'],
            'fiscal_address' => ['required', 'string', 'max:1000'],
            'id_cif' => ['nullable', 'string', 'max:30'],
            'cfdi_use' => ['required', 'string', 'max:10'],
            'csf_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        if ($request->hasFile('csf_pdf')) {
            $path = $request->file('csf_pdf')->store("companies/{$company->id}/fiscal", 'local');
            $validated['csf_path'] = $path;
        }

        unset($validated['csf_pdf']);
        $validated['rfc'] = strtoupper(trim($validated['rfc']));

        $company->update($validated);

        return back()->with('status', 'Datos fiscales actualizados correctamente.');
    }
}