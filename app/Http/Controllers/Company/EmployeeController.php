<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $company = Auth::user()->company;

        $employees = $company->users()
            ->role('Empleado')
            ->with('branch')
            ->latest()
            ->get();

        $activeCount = $employees->where('is_active', true)->count();

        return view('company.employees.index', compact('company', 'employees', 'activeCount'));
    }

    public function create(): View|RedirectResponse
    {
        $company = Auth::user()->company;
        $activeCount = $company->users()->role('Empleado')->where('is_active', true)->count();

        if ($activeCount >= $company->max_employees) {
            return redirect()
                ->route('company.employees.index')
                ->with('error', "Has alcanzado el límite de {$company->max_employees} empleados activos de tu plan.");
        }

        $branches = $company->branches()->orderBy('name')->get();

        return view('company.employees.create', compact('company', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Auth::user()->company;
        $activeCount = $company->users()->role('Empleado')->where('is_active', true)->count();

        if ($activeCount >= $company->max_employees) {
            return redirect()
                ->route('company.employees.index')
                ->with('error', "Has alcanzado el límite de {$company->max_employees} empleados activos de tu plan.");
        }

        $validated = $this->validateEmployeeRequest($request, $company);

        $faceDescriptor = !empty($validated['face_descriptor'])
            ? json_decode($validated['face_descriptor'], true)
            : null;

        $employee = User::create([
            'company_id' => $company->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'name' => $validated['name'],
            'employee_number' => $validated['employee_number'] ?? null,
            'rfc' => $validated['rfc'] ?? null,
            'curp' => $validated['curp'] ?? null,
            'nss_imss' => $validated['nss_imss'] ?? null,
            'codigo_postal' => $validated['codigo_postal'] ?? null,
            'regimen_fiscal' => $validated['regimen_fiscal'] ?? '605',
            'position' => $validated['position'] ?? null,
            'department' => $validated['department'] ?? null,
            'hire_date' => $validated['hire_date'] ?? null,
            'daily_salary' => $validated['daily_salary'] ?? null,
            'integrated_daily_salary' => $validated['integrated_daily_salary'] ?? null,
            'contract_type' => $validated['contract_type'] ?? null,
            'workday_type' => $validated['workday_type'] ?? null,
            'payment_frequency' => $validated['payment_frequency'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'clabe' => $validated['clabe'] ?? null,
            'infonavit_credit' => $validated['infonavit_credit'] ?? null,
            'fonacot_credit' => $validated['fonacot_credit'] ?? null,
            'pin' => $validated['pin'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_relationship' => $validated['emergency_contact_relationship'] ?? null,
            'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
            'blood_type' => $validated['blood_type'] ?? null,
            'allergies_notes' => $validated['allergies_notes'] ?? null,
            'password' => !empty($validated['password']) ? Hash::make($validated['password']) : null,
            'allow_remote_checkin' => $request->boolean('allow_remote_checkin'),
            'face_descriptor' => $faceDescriptor,
            'is_active' => true,
        ]);

        $employee->assignRole('Empleado');

        return redirect()
            ->route('company.employees.index')
            ->with('status', 'Empleado registrado correctamente.');
    }

    public function edit(User $employee): View
    {
        $company = Auth::user()->company;
        abort_if($employee->company_id !== $company->id || !$employee->hasRole('Empleado'), 403);

        $branches = $company->branches()->orderBy('name')->get();

        return view('company.employees.edit', compact('company', 'employee', 'branches'));
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $company = Auth::user()->company;
        abort_if($employee->company_id !== $company->id || !$employee->hasRole('Empleado'), 403);

        $validated = $this->validateEmployeeRequest($request, $company, $employee);

        $data = [
            'branch_id' => $validated['branch_id'] ?? null,
            'name' => $validated['name'],
            'employee_number' => $validated['employee_number'] ?? null,
            'rfc' => $validated['rfc'] ?? null,
            'curp' => $validated['curp'] ?? null,
            'nss_imss' => $validated['nss_imss'] ?? null,
            'codigo_postal' => $validated['codigo_postal'] ?? null,
            'regimen_fiscal' => $validated['regimen_fiscal'] ?? '605',
            'position' => $validated['position'] ?? null,
            'department' => $validated['department'] ?? null,
            'hire_date' => $validated['hire_date'] ?? null,
            'daily_salary' => $validated['daily_salary'] ?? null,
            'integrated_daily_salary' => $validated['integrated_daily_salary'] ?? null,
            'contract_type' => $validated['contract_type'] ?? null,
            'workday_type' => $validated['workday_type'] ?? null,
            'payment_frequency' => $validated['payment_frequency'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'clabe' => $validated['clabe'] ?? null,
            'infonavit_credit' => $validated['infonavit_credit'] ?? null,
            'fonacot_credit' => $validated['fonacot_credit'] ?? null,
            'pin' => $validated['pin'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_relationship' => $validated['emergency_contact_relationship'] ?? null,
            'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
            'blood_type' => $validated['blood_type'] ?? null,
            'allergies_notes' => $validated['allergies_notes'] ?? null,
            'allow_remote_checkin' => $request->boolean('allow_remote_checkin'),
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        if (!empty($validated['face_descriptor'])) {
            $data['face_descriptor'] = json_decode($validated['face_descriptor'], true);
        }

        $employee->update($data);

        return redirect()
            ->route('company.employees.index')
            ->with('status', 'Expediente del empleado actualizado correctamente.');
    }

    public function toggleStatus(User $employee): RedirectResponse
    {
        $company = Auth::user()->company;
        abort_if($employee->company_id !== $company->id || !$employee->hasRole('Empleado'), 403);

        if (!$employee->is_active) {
            $activeCount = $company->users()->role('Empleado')->where('is_active', true)->count();
            if ($activeCount >= $company->max_employees) {
                return redirect()
                    ->route('company.employees.index')
                    ->with('error', "No puedes reactivar a {$employee->name}: ya alcanzaste el límite de {$company->max_employees} empleados activos.");
            }
        }

        $employee->update(['is_active' => !$employee->is_active]);

        $msg = $employee->is_active ? 'Empleado reactivado correctamente.' : 'Empleado dado de baja temporalmente.';

        return redirect()->route('company.employees.index')->with('status', $msg);
    }

    public function importForm(): View
    {
        $company = Auth::user()->company;
        $activeCount = $company->users()->role('Empleado')->where('is_active', true)->count();
        $remainingSlots = max(0, $company->max_employees - $activeCount);

        return view('company.employees.import', compact('company', 'activeCount', 'remainingSlots'));
    }

    public function downloadTemplate(): StreamedResponse
    {
        $company = Auth::user()->company;
        $firstBranch = $company->branches()->orderBy('name')->value('name') ?? 'Matriz';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="layout_empleados_checador.csv"',
        ];

        return response()->stream(function () use ($firstBranch) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'nombre',
                'no_empleado',
                'puesto',
                'departamento',
                'rfc',
                'curp',
                'nss_imss',
                'codigo_postal',
                'regimen_fiscal',
                'fecha_ingreso',
                'salario_diario',
                'salario_diario_integrado',
                'pin',
                'sucursal',
                'checado_remoto',
                'telefono',
                'correo',
            ]);

            fputcsv($handle, [
                'Juan Pérez López',
                '001',
                'Ventas',
                'Administracion',
                'PELJ850101ABC',
                'PELJ850101HQRRLN01',
                '82129203616',
                '77500',
                '605',
                '2024-01-15',
                '350.00',
                '367.26',
                '4821',
                $firstBranch,
                'NO',
                '9981234567',
                '',
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'csv_file.required' => 'Selecciona un archivo CSV para importar.',
            'csv_file.mimes' => 'El archivo debe tener extensión .csv (guardado desde Excel como CSV UTF-8 o CSV).',
        ]);

        $company = Auth::user()->company;
        $activeCount = $company->users()->role('Empleado')->where('is_active', true)->count();

        if ($activeCount >= $company->max_employees) {
            return back()->with('error', "Ya alcanzaste el límite de {$company->max_employees} empleados activos de tu plan.");
        }

        $path = $request->file('csv_file')->getRealPath();
        $rawContent = file_get_contents($path);

        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        if (!mb_check_encoding($rawContent, 'UTF-8')) {
            $rawContent = mb_convert_encoding($rawContent, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($rawContent));
        if (count($lines) < 2) {
            return back()->with('error', 'El archivo está vacío o solo contiene encabezados.');
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';

        $headerRow = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            str_getcsv($lines[0], $delimiter)
        );

        if (!in_array('nombre', $headerRow, true)) {
            return back()->with('error', 'El archivo no tiene la columna obligatoria "nombre". Descarga el layout oficial.');
        }

        $branchesMap = $company->branches()
            ->get()
            ->mapWithKeys(fn ($b) => [mb_strtolower(trim($b->name)) => $b->id])
            ->all();

        $existingRfcs = array_flip(
            $company->users()->whereNotNull('rfc')->pluck('rfc')->map(fn ($v) => strtoupper($v))->all()
        );
        $existingCurps = array_flip(
            $company->users()->whereNotNull('curp')->pluck('curp')->map(fn ($v) => strtoupper($v))->all()
        );
        $existingPins = array_flip(
            $company->users()->whereNotNull('pin')->pluck('pin')->map(fn ($v) => trim($v))->all()
        );
        $existingEmails = array_flip(
            User::whereNotNull('email')->pluck('email')->map(fn ($v) => strtolower($v))->all()
        );

        $created = 0;
        $skipped = [];

        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            $rowNumber = $i + 1;
            $cols = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($headerRow as $idx => $key) {
                $row[$key] = isset($cols[$idx]) ? trim((string) $cols[$idx]) : '';
            }

            if ($activeCount >= $company->max_employees) {
                $skipped[] = "Fila {$rowNumber}: Omitida porque alcanzaste el límite de {$company->max_employees} empleados de tu plan.";
                continue;
            }

            $name = $row['nombre'] ?? '';
            if ($name === '') {
                $skipped[] = "Fila {$rowNumber}: El nombre es obligatorio.";
                continue;
            }

            // RFC
            $rfc = null;
            if (!empty($row['rfc'])) {
                $rfc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $row['rfc']));
                if (strlen($rfc) < 12 || strlen($rfc) > 13) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): RFC inválido ({$row['rfc']}), debe tener 12 o 13 caracteres.";
                    continue;
                }
                if (isset($existingRfcs[$rfc])) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): El RFC {$rfc} ya está registrado en la empresa.";
                    continue;
                }
            }

            // CURP
            $curp = null;
            if (!empty($row['curp'])) {
                $curp = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $row['curp']));
                if (strlen($curp) !== 18) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): CURP inválido ({$row['curp']}), debe tener 18 caracteres.";
                    continue;
                }
                if (isset($existingCurps[$curp])) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): La CURP {$curp} ya está registrada en la empresa.";
                    continue;
                }
            }

            // PIN (o autogenerado de 4 dígitos)
            $pin = !empty($row['pin']) ? trim($row['pin']) : null;
            if ($pin !== null) {
                if (strlen($pin) > 10) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): El PIN excede 10 caracteres.";
                    continue;
                }
                if (isset($existingPins[$pin])) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): El PIN {$pin} ya está en uso por otro empleado.";
                    continue;
                }
            } else {
                do {
                    $pin = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
                } while (isset($existingPins[$pin]));
            }

            // Correo
            $email = !empty($row['correo']) ? strtolower($row['correo']) : null;
            if ($email !== null) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): Correo inválido ({$email}).";
                    continue;
                }
                if (isset($existingEmails[$email])) {
                    $skipped[] = "Fila {$rowNumber} ({$name}): El correo {$email} ya existe en el sistema.";
                    continue;
                }
            }

            // Sucursal
            $branchId = null;
            if (!empty($row['sucursal'])) {
                $branchId = $branchesMap[mb_strtolower($row['sucursal'])] ?? null;
            }

            // Checado remoto
            $remoteVal = mb_strtolower($row['checado_remoto'] ?? '');
            $allowRemote = in_array($remoteVal, ['si', 'sí', '1', 'true', 'yes'], true);

            // Salarios y fecha
            $dailySalary = !empty($row['salario_diario']) && is_numeric($row['salario_diario'])
                ? (float) $row['salario_diario']
                : null;
            $sdi = !empty($row['salario_diario_integrado']) && is_numeric($row['salario_diario_integrado'])
                ? (float) $row['salario_diario_integrado']
                : null;
            $hireDate = !empty($row['fecha_ingreso']) && strtotime($row['fecha_ingreso'])
                ? date('Y-m-d', strtotime($row['fecha_ingreso']))
                : null;

            $employee = User::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'name' => $name,
                'employee_number' => !empty($row['no_empleado']) ? substr($row['no_empleado'], 0, 30) : null,
                'position' => !empty($row['puesto']) ? substr($row['puesto'], 0, 100) : null,
                'department' => !empty($row['departamento']) ? substr($row['departamento'], 0, 100) : null,
                'rfc' => $rfc,
                'curp' => $curp,
                'nss_imss' => !empty($row['nss_imss']) ? substr(preg_replace('/\D/', '', $row['nss_imss']), 0, 11) : null,
                'codigo_postal' => !empty($row['codigo_postal']) ? substr(preg_replace('/\D/', '', $row['codigo_postal']), 0, 5) : null,
                'regimen_fiscal' => !empty($row['regimen_fiscal']) ? substr($row['regimen_fiscal'], 0, 5) : '605',
                'hire_date' => $hireDate,
                'daily_salary' => $dailySalary,
                'integrated_daily_salary' => $sdi,
                'pin' => $pin,
                'phone' => !empty($row['telefono']) ? substr($row['telefono'], 0, 20) : null,
                'email' => $email,
                'password' => null,
                'allow_remote_checkin' => $allowRemote,
                'is_active' => true,
            ]);

            $employee->assignRole('Empleado');

            if ($rfc !== null) {
                $existingRfcs[$rfc] = true;
            }
            if ($curp !== null) {
                $existingCurps[$curp] = true;
            }
            $existingPins[$pin] = true;
            if ($email !== null) {
                $existingEmails[$email] = true;
            }

            $activeCount++;
            $created++;
        }

        return redirect()
            ->route('company.employees.import.form')
            ->with('status', "Importación finalizada: {$created} empleado(s) registrado(s) correctamente.")
            ->with('import_skipped', $skipped);
    }

    private function validateEmployeeRequest(Request $request, Company $company, ?User $employee = null): array
    {
        $merge = [];
        if ($request->filled('rfc')) {
            $merge['rfc'] = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $request->input('rfc')));
        }
        if ($request->filled('curp')) {
            $merge['curp'] = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $request->input('curp')));
        }
        if ($request->filled('pin')) {
            $merge['pin'] = trim($request->input('pin'));
        }
        if ($request->filled('nss_imss')) {
            $merge['nss_imss'] = preg_replace('/\D/', '', $request->input('nss_imss'));
        }
        if ($request->filled('clabe')) {
            $merge['clabe'] = preg_replace('/\D/', '', $request->input('clabe'));
        }
        if ($request->filled('codigo_postal')) {
            $merge['codigo_postal'] = preg_replace('/\D/', '', $request->input('codigo_postal'));
        }
        if (!empty($merge)) {
            $request->merge($merge);
        }

        $rfcUnique = Rule::unique('users', 'rfc')->where('company_id', $company->id);
        $curpUnique = Rule::unique('users', 'curp')->where('company_id', $company->id);
        $pinUnique = Rule::unique('users', 'pin')->where('company_id', $company->id);
        $emailUnique = Rule::unique('users', 'email');

        if ($employee) {
            $rfcUnique->ignore($employee->id);
            $curpUnique->ignore($employee->id);
            $pinUnique->ignore($employee->id);
            $emailUnique->ignore($employee->id);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_number' => ['nullable', 'string', 'max:30'],
            'rfc' => ['nullable', 'string', 'min:12', 'max:13', $rfcUnique],
            'curp' => ['nullable', 'string', 'size:18', $curpUnique],
            'nss_imss' => ['nullable', 'string', 'size:11'],
            'codigo_postal' => ['nullable', 'string', 'size:5'],
            'regimen_fiscal' => ['nullable', 'string', 'max:5'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'hire_date' => ['nullable', 'date'],
            'daily_salary' => ['nullable', 'numeric', 'min:0'],
            'integrated_daily_salary' => ['nullable', 'numeric', 'min:0'],
            'contract_type' => ['nullable', 'string', 'max:50'],
            'workday_type' => ['nullable', 'string', 'max:30'],
            'payment_frequency' => ['nullable', 'string', 'max:30'],
            'bank_name' => ['nullable', 'string', 'max:60'],
            'clabe' => ['nullable', 'string', 'size:18'],
            'infonavit_credit' => ['nullable', 'string', 'max:30'],
            'fonacot_credit' => ['nullable', 'string', 'max:30'],
            'pin' => ['nullable', 'string', 'max:10', $pinUnique],
            'email' => ['nullable', 'string', 'email', 'max:255', $emailUnique],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:50'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'blood_type' => ['nullable', 'string', 'max:10'],
            'allergies_notes' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'allow_remote_checkin' => ['nullable', 'boolean'],
            'face_descriptor' => ['nullable', 'string'],
        ], [
            'rfc.unique' => 'Este RFC ya está registrado en tu empresa.',
            'rfc.min' => 'El RFC debe tener 12 o 13 caracteres.',
            'curp.unique' => 'Esta CURP ya está registrada en tu empresa.',
            'curp.size' => 'La CURP debe tener exactamente 18 caracteres.',
            'nss_imss.size' => 'El NSS del IMSS debe tener exactamente 11 dígitos.',
            'codigo_postal.size' => 'El código postal debe tener 5 dígitos.',
            'clabe.size' => 'La CLABE interbancaria debe tener exactamente 18 dígitos.',
            'pin.unique' => 'Este PIN ya lo usa otro empleado de tu empresa.',
            'email.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);
    }
    public function destroy(User $employee): RedirectResponse
    {
        $company = Auth::user()->company;
        abort_if($employee->company_id !== $company->id || !$employee->hasRole('Empleado'), 403);

        $name = $employee->name;
        $employee->delete();

        return redirect()
            ->route('company.employees.index')
            ->with('status', "Empleado {$name} eliminado permanentemente.");
    }
}