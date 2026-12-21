<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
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

        if ($request->filled('rfc')) {
            $request->merge([
                'rfc' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $request->input('rfc'))),
            ]);
        }

        if ($request->filled('pin')) {
            $request->merge([
                'pin' => trim($request->input('pin')),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_number' => ['nullable', 'string', 'max:30'],
            'rfc' => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                Rule::unique('users', 'rfc')->where('company_id', $company->id),
            ],
            'position' => ['nullable', 'string', 'max:100'],
            'pin' => [
                'nullable',
                'string',
                'max:10',
                Rule::unique('users', 'pin')->where('company_id', $company->id),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'allow_remote_checkin' => ['nullable', 'boolean'],
            'face_descriptor' => ['nullable', 'string'],
        ], [
            'rfc.unique' => 'Este RFC ya está registrado en tu empresa.',
            'rfc.min' => 'El RFC debe tener 12 o 13 caracteres.',
            'pin.unique' => 'Este PIN ya lo usa otro empleado de tu empresa.',
            'email.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        $faceDescriptor = !empty($validated['face_descriptor'])
            ? json_decode($validated['face_descriptor'], true)
            : null;

        $employee = User::create([
            'company_id' => $company->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'name' => $validated['name'],
            'employee_number' => $validated['employee_number'] ?? null,
            'rfc' => $validated['rfc'] ?? null,
            'position' => $validated['position'] ?? null,
            'pin' => $validated['pin'] ?? null,
            'email' => $validated['email'] ?? null,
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

        if ($request->filled('rfc')) {
            $request->merge([
                'rfc' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $request->input('rfc'))),
            ]);
        }

        if ($request->filled('pin')) {
            $request->merge([
                'pin' => trim($request->input('pin')),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_number' => ['nullable', 'string', 'max:30'],
            'rfc' => [
                'nullable',
                'string',
                'min:12',
                'max:13',
                Rule::unique('users', 'rfc')->where('company_id', $company->id)->ignore($employee->id),
            ],
            'position' => ['nullable', 'string', 'max:100'],
            'pin' => [
                'nullable',
                'string',
                'max:10',
                Rule::unique('users', 'pin')->where('company_id', $company->id)->ignore($employee->id),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $company->id)],
            'allow_remote_checkin' => ['nullable', 'boolean'],
            'face_descriptor' => ['nullable', 'string'],
        ], [
            'rfc.unique' => 'Este RFC ya está registrado en tu empresa.',
            'rfc.min' => 'El RFC debe tener 12 o 13 caracteres.',
            'pin.unique' => 'Este PIN ya lo usa otro empleado de tu empresa.',
            'email.unique' => 'Este correo electrónico ya está en uso.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
        ]);

        $data = [
            'name' => $validated['name'],
            'employee_number' => $validated['employee_number'] ?? null,
            'rfc' => $validated['rfc'] ?? null,
            'position' => $validated['position'] ?? null,
            'pin' => $validated['pin'] ?? null,
            'email' => $validated['email'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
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
            ->with('status', 'Datos del empleado actualizados correctamente.');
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
            // BOM UTF-8 para que Excel abra acentos y ñ correctamente
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'nombre',
                'no_empleado',
                'puesto',
                'rfc',
                'pin',
                'sucursal',
                'checado_remoto',
                'correo',
            ]);

            // Fila de ejemplo
            fputcsv($handle, [
                'Juan Pérez López',
                '001',
                'Ventas',
                'PELJ850101ABC',
                '4821',
                $firstBranch,
                'NO',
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

        // Quitar BOM UTF-8 si existe y convertir a UTF-8 si viene de Excel ANSI/Windows-1252
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        if (!mb_check_encoding($rawContent, 'UTF-8')) {
            $rawContent = mb_convert_encoding($rawContent, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($rawContent));
        if (count($lines) < 2) {
            return back()->with('error', 'El archivo está vacío o solo contiene encabezados.');
        }

        // Detectar delimitador automáticamente (, o ;)
        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';

        $headerRow = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            str_getcsv($lines[0], $delimiter)
        );

        if (!in_array('nombre', $headerRow, true)) {
            return back()->with('error', 'El archivo no tiene la columna obligatoria "nombre". Descarga el layout oficial.');
        }

        // Catálogos en memoria para validar rápido sin saturar MySQL
        $branchesMap = $company->branches()
            ->get()
            ->mapWithKeys(fn ($b) => [mb_strtolower(trim($b->name)) => $b->id])
            ->all();

        $existingRfcs = array_flip(
            $company->users()->whereNotNull('rfc')->pluck('rfc')->map(fn ($v) => strtoupper($v))->all()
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

            // Normalizar RFC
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

            // Normalizar o generar PIN único de 4 dígitos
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

            // Validar correo si viene lleno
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

            // Sucursal por nombre
            $branchId = null;
            if (!empty($row['sucursal'])) {
                $branchKey = mb_strtolower($row['sucursal']);
                $branchId = $branchesMap[$branchKey] ?? null;
            }

            // Checado remoto (SI / SÍ / 1 / TRUE)
            $remoteVal = mb_strtolower($row['checado_remoto'] ?? '');
            $allowRemote = in_array($remoteVal, ['si', 'sí', '1', 'true', 'yes'], true);

            $employee = User::create([
                'company_id' => $company->id,
                'branch_id' => $branchId,
                'name' => $name,
                'employee_number' => !empty($row['no_empleado']) ? substr($row['no_empleado'], 0, 30) : null,
                'position' => !empty($row['puesto']) ? substr($row['puesto'], 0, 100) : null,
                'rfc' => $rfc,
                'pin' => $pin,
                'email' => $email,
                'password' => null,
                'allow_remote_checkin' => $allowRemote,
                'is_active' => true,
            ]);

            $employee->assignRole('Empleado');

            // Registrar en memoria para evitar duplicados dentro del mismo CSV
            if ($rfc !== null) {
                $existingRfcs[$rfc] = true;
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
}