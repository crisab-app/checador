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
}