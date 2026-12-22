<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function index(): View
    {
        $employee = Auth::user()->load(['company', 'branch']);
        $branch = $employee->branch;

        $todayAttendances = Attendance::where('user_id', $employee->id)
            ->whereDate('checked_at', today())
            ->orderByDesc('checked_at')
            ->get();

        $lastToday = $todayAttendances->first();
        $nextType = (!$lastToday || $lastToday->type === 'out') ? 'in' : 'out';

        return view('employee.checkin.index', compact(
            'employee',
            'branch',
            'todayAttendances',
            'nextType'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $employee = Auth::user()->load(['company', 'branch']);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'latitude.required' => 'No se pudo obtener tu ubicación GPS. Activa la ubicación e intenta de nuevo.',
            'longitude.required' => 'No se pudo obtener tu ubicación GPS. Activa la ubicación e intenta de nuevo.',
        ]);

        // Candado anti-duplicados (2 minutos)
        $recent = Attendance::where('user_id', $employee->id)
            ->where('checked_at', '>=', now()->subMinutes(2))
            ->latest('checked_at')
            ->first();

        if ($recent) {
            return response()->json([
                'ok' => false,
                'cooldown' => true,
                'message' => 'Tu registro ya fue guardado hace un momento. Espera 2 minutos antes de volver a checar.',
            ], 429);
        }

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $branch = $employee->branch;

        $distanceMeters = null;
        $isWithinGeofence = null;

        if ($branch && $branch->latitude !== null && $branch->longitude !== null) {
            $distanceMeters = $this->calculateDistanceMeters(
                $lat,
                $lng,
                $branch->latitude,
                $branch->longitude
            );
            $radius = $branch->geofence_radius_meters ?: 100;
            $isWithinGeofence = $distanceMeters <= $radius;
        }

        // Validar geocerca si el empleado NO tiene permiso de checado remoto
        if (!$employee->allow_remote_checkin) {
            if ($branch && $branch->require_geofence) {
                if ($branch->latitude === null || $branch->longitude === null) {
                    return response()->json([
                        'ok' => false,
                        'message' => "La sucursal {$branch->name} aún no tiene coordenadas GPS configuradas. Contacta a tu administrador.",
                    ], 422);
                }

                if (!$isWithinGeofence) {
                    $radius = $branch->geofence_radius_meters ?: 100;

                    return response()->json([
                        'ok' => false,
                        'distance_meters' => $distanceMeters,
                        'message' => "Estás fuera del rango permitido de {$branch->name} (a {$distanceMeters}m; el límite es {$radius}m).",
                    ], 422);
                }
            }
        }

        $isRemote = $employee->allow_remote_checkin && ($isWithinGeofence !== true);

        // Determinar automáticamente Entrada ('in') o Salida ('out')
        $lastToday = Attendance::where('user_id', $employee->id)
            ->whereDate('checked_at', today())
            ->latest('checked_at')
            ->first();

        $type = (!$lastToday || $lastToday->type === 'out') ? 'in' : 'out';

        $attendance = Attendance::create([
            'company_id' => $employee->company_id,
            'branch_id' => $branch?->id,
            'user_id' => $employee->id,
            'type' => $type,
            'method' => 'mobile_gps',
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy_meters' => isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null,
            'distance_meters' => $distanceMeters,
            'is_within_geofence' => $isWithinGeofence,
            'is_remote' => $isRemote,
            'notes' => $validated['notes'] ?? null,
            'checked_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'type' => $type,
            'time' => $attendance->checked_at->format('h:i:s A'),
            'distance_meters' => $distanceMeters,
            'is_within_geofence' => $isWithinGeofence,
            'is_remote' => $isRemote,
            'message' => $type === 'in'
                ? 'Entrada registrada correctamente.'
                : 'Salida registrada correctamente.',
        ]);
    }

    /**
     * Calcula la distancia en metros entre dos coordenadas usando la fórmula de Haversine.
     */
    private function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000; // metros

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }
}