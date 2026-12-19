<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KioskController extends Controller
{
    public function index(Request $request): View
    {
        $company = Auth::user()->company;
        $branches = $company->branches()->orderBy('name')->get();
        $selectedBranchId = $request->query('branch_id', $branches->first()?->id);

        $employees = $company->users()
            ->role('Empleado')
            ->where('is_active', true)
            ->whereNotNull('face_descriptor')
            ->get(['id', 'name', 'employee_number', 'face_descriptor']);

        return view('company.kiosk.index', compact('company', 'branches', 'selectedBranchId', 'employees'));
    }

    public function checkIn(Request $request): JsonResponse
    {
        $company = Auth::user()->company;

        $validated = $request->validate([
            'method' => ['required', 'in:kiosk_face,kiosk_pin'],
            'user_id' => ['nullable', 'integer'],
            'pin' => ['nullable', 'string', 'max:10'],
            'branch_id' => ['nullable', 'string', 'max:36'],
            'confidence' => ['nullable', 'numeric'],
        ]);

        if ($validated['method'] === 'kiosk_face') {
            $employee = $company->users()
                ->role('Empleado')
                ->where('is_active', true)
                ->find($validated['user_id']);
        } else {
            $employee = $company->users()
                ->role('Empleado')
                ->where('is_active', true)
                ->where('pin', $validated['pin'])
                ->first();
        }

        if (!$employee) {
            return response()->json([
                'ok' => false,
                'message' => 'Empleado no encontrado o inactivo.',
            ], 404);
        }

        // Candado anti-duplicados (2 minutos entre checadas del mismo empleado)
        $recent = Attendance::where('user_id', $employee->id)
            ->where('checked_at', '>=', now()->subMinutes(2))
            ->latest('checked_at')
            ->first();

        if ($recent) {
            return response()->json([
                'ok' => false,
                'cooldown' => true,
                'message' => "{$employee->name}, tu registro ya fue guardado hace un momento.",
            ], 429);
        }

        // Determinar automáticamente si toca Entrada ('in') o Salida ('out') hoy
        $lastToday = Attendance::where('user_id', $employee->id)
            ->whereDate('checked_at', today())
            ->latest('checked_at')
            ->first();

        $type = (!$lastToday || $lastToday->type === 'out') ? 'in' : 'out';

        $attendance = Attendance::create([
            'company_id' => $company->id,
            'branch_id' => $validated['branch_id'] ?? $employee->branch_id,
            'user_id' => $employee->id,
            'type' => $type,
            'method' => $validated['method'],
            'confidence' => $validated['confidence'] ?? null,
            'checked_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'type' => $type,
            'employee_name' => $employee->name,
            'employee_number' => $employee->employee_number,
            'time' => $attendance->checked_at->format('h:i:s A'),
            'message' => $type === 'in'
                ? "Entrada registrada: {$employee->name}"
                : "Salida registrada: {$employee->name}",
        ]);
    }
}