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
    /**
     * Precisión GPS máxima aceptada (en metros) cuando la geocerca es obligatoria.
     * Bloquea ubicaciones aproximadas por IP/WiFi (ej. > 1,000 m) sin afectar celulares en interiores.
     */
    private const MAX_GPS_ACCURACY_METERS = 200;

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

        $hasFaceDescriptor = is_array($employee->face_descriptor)
            && count($employee->face_descriptor) === 128;

        $requiresGeofence = !$employee->allow_remote_checkin
            && (!$branch || (bool) $branch->require_geofence);

        return view('employee.checkin.index', compact(
            'employee',
            'branch',
            'todayAttendances',
            'nextType',
            'hasFaceDescriptor',
            'requiresGeofence'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $employee = Auth::user()->load(['company', 'branch']);

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'face_verified' => ['nullable', 'boolean'],
            'confidence' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'latitude.numeric' => 'Las coordenadas GPS recibidas no son válidas.',
            'longitude.numeric' => 'Las coordenadas GPS recibidas no son válidas.',
        ]);

        // Exigir verificación facial si el empleado ya tiene descriptor registrado
        $hasFaceDescriptor = is_array($employee->face_descriptor)
            && count($employee->face_descriptor) === 128;

        $faceVerified = (bool) ($validated['face_verified'] ?? false);
        $confidence = isset($validated['confidence']) ? (float) $validated['confidence'] : null;

        if ($hasFaceDescriptor && (!$faceVerified || $confidence === null || $confidence < 50)) {
            return response()->json([
                'ok' => false,
                'message' => 'Debes verificar tu rostro con la cámara antes de registrar tu asistencia.',
            ], 422);
        }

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

        $branch = $employee->branch;

        $hasUserCoords = isset($validated['latitude'], $validated['longitude'])
            && $validated['latitude'] !== ''
            && $validated['longitude'] !== '';

        $lat = $hasUserCoords ? (float) $validated['latitude'] : null;
        $lng = $hasUserCoords ? (float) $validated['longitude'] : null;
        $accuracyMeters = isset($validated['accuracy_meters']) && $validated['accuracy_meters'] !== ''
            ? (float) $validated['accuracy_meters']
            : null;

        $hasBranchCoords = $branch
            && $branch->latitude !== null
            && $branch->longitude !== null;

        $radius = $branch ? (int) ($branch->geofence_radius_meters ?: 100) : 100;

        $distanceMeters = null;
        $isWithinGeofence = null;

        if ($hasBranchCoords && $hasUserCoords) {
            $distanceMeters = $this->calculateDistanceMeters(
                $lat,
                $lng,
                (float) $branch->latitude,
                (float) $branch->longitude
            );
            $isWithinGeofence = $distanceMeters <= $radius;
        }

        // Regla definida exclusivamente por el Administrador en BD:
        // Obligatoria si el empleado NO es remoto y (no tiene sucursal o su sucursal exige geocerca).
        $mustEnforceGeofence = !$employee->allow_remote_checkin
            && (!$branch || (bool) $branch->require_geofence);

        if ($mustEnforceGeofence) {
            if (!$branch) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No tienes una sucursal asignada. Solicita a tu administrador asignarte una sucursal o habilitar el checado sin geocerca.',
                ], 422);
            }

            if (!$hasBranchCoords) {
                return response()->json([
                    'ok' => false,
                    'message' => "La sucursal {$branch->name} aún no tiene coordenadas GPS configuradas. Contacta a tu administrador.",
                ], 422);
            }

            if (!$hasUserCoords) {
                return response()->json([
                    'ok' => false,
                    'message' => "No se pudo obtener tu ubicación GPS. Activa la ubicación para registrar tu asistencia en {$branch->name}.",
                ], 422);
            }

            if ($accuracyMeters !== null && $accuracyMeters > self::MAX_GPS_ACCURACY_METERS) {
                return response()->json([
                    'ok' => false,
                    'accuracy_meters' => (int) round($accuracyMeters),
                    'message' => 'La señal GPS es muy imprecisa (' . round($accuracyMeters) . ' m). Activa la ubicación exacta desde tu celular e intenta de nuevo.',
                ], 422);
            }

            if ($isWithinGeofence === false) {
                return response()->json([
                    'ok' => false,
                    'distance_meters' => $distanceMeters,
                    'message' => "Estás fuera del rango permitido de {$branch->name} (a {$distanceMeters} m; el límite es {$radius} m).",
                ], 422);
            }
        }

        // Se marca como remoto si el empleado tiene permiso remoto o checó fuera del radio permitido
        $isRemote = ((bool) $employee->allow_remote_checkin && $isWithinGeofence !== true)
            || ($isWithinGeofence === false);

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
            'method' => $hasFaceDescriptor ? 'mobile_face_gps' : 'mobile_gps',
            'confidence' => $hasFaceDescriptor ? $confidence : null,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy_meters' => $accuracyMeters,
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

        $a = min(1.0, max(0.0, $a));
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }
}