<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public static function methodLabels(): array
    {
        return [
            'kiosk_face' => 'Kiosco · Rostro',
            'kiosk_pin' => 'Kiosco · PIN',
            'mobile_face_gps' => 'Móvil · Rostro + GPS',
            'mobile_gps' => 'Móvil · GPS',
        ];
    }

    /**
     * Pestaña Inicio: KPIs, gráfica de 30 días, histograma de llegadas y diagnósticos.
     */
    public function index(): View
    {
        $company = $this->currentCompany();
        $tz = $this->timezone($company);
        $nowLocal = now()->timezone($tz);
        $todayStr = $nowLocal->toDateString();
        $startStr = $nowLocal->copy()->subDays(29)->toDateString();

        $activeEmployees = User::where('company_id', $company->id)
            ->where('is_active', true)
            ->role('Empleado')
            ->get(['id', 'name', 'branch_id', 'is_active']);

        $activeCount = $activeEmployees->count();

        [$rangeStartDb, $rangeEndDb] = $this->dbBounds($startStr, $todayStr, $tz);

        $attendances = Attendance::where('company_id', $company->id)
            ->whereBetween('checked_at', [$rangeStartDb, $rangeEndDb])
            ->with('user:id,name,branch_id')
            ->orderBy('checked_at')
            ->get();

        // Agrupar marcas por fecha local (Y-m-d)
        $byDate = $attendances->groupBy(fn (Attendance $a) => $a->checked_at->copy()->timezone($tz)->toDateString());

        // Construir filas del día de hoy para KPIs exactos
        $todayAttendances = $byDate->get($todayStr, collect());
        $todaySummary = $this->summarizeDayForEmployees($activeEmployees, $todayAttendances, $todayStr, $tz, true);

        $presentToday = $todaySummary->filter(fn (array $r) => $r['punch_count'] > 0)->count();
        $inShiftNow = $todaySummary->filter(fn (array $r) => $r['status'] === 'En turno')->count();
        $outsToday = $todayAttendances->where('type', 'out')->count();
        $flaggedToday = $todayAttendances->filter(fn (Attendance $a) => $this->isFlagged($a))->count();
        $totalPunchesToday = $todayAttendances->count();

        // Serie diaria de los últimos 30 días (En sucursal vs Remoto / fuera de rango)
        $dailySeries = [];
        $period = CarbonPeriod::create($startStr, $todayStr);
        $totalPresentAcrossDays = 0;

        foreach ($period as $day) {
            $dateKey = $day->toDateString();
            $dayLogs = $byDate->get($dateKey, collect());

            $byEmpDay = $dayLogs->groupBy('user_id');
            $dayTotal = $byEmpDay->count();
            $dayFlagged = $byEmpDay->filter(fn (Collection $items) => $items->contains(fn (Attendance $a) => $this->isFlagged($a)))->count();
            $dayOnSite = $dayTotal - $dayFlagged;

            $totalPresentAcrossDays += $dayTotal;

            $dailySeries[] = [
                'date' => $dateKey,
                'label' => $day->format('d/m'),
                'on_site' => $dayOnSite,
                'flagged' => $dayFlagged,
                'total' => $dayTotal,
            ];
        }

        $avg30Days = $totalPresentAcrossDays > 0 && $totalPresentAcrossDays < 3
            ? round($totalPresentAcrossDays / 30, 2)
            : round($totalPresentAcrossDays / 30, 1);

        $attRate30 = $activeCount > 0
            ? min(100, round(($totalPresentAcrossDays / (30 * $activeCount)) * 100, 1))
            : 0;

        // Histograma "¿A qué hora llegan?" (primera entrada de cada empleado-día)
        $arrivalBuckets = [];
        // Asistencia por día de la semana (1=Lun ... 7=Dom)
        $weekdayLabels = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
        $weekdayOccurrences = array_fill(1, 7, 0);
        $weekdayPresent = array_fill(1, 7, 0);

        foreach ($period as $day) {
            $iso = $day->dayOfWeekIso;
            $weekdayOccurrences[$iso]++;
            $dateKey = $day->toDateString();
            $dayLogs = $byDate->get($dateKey, collect());
            if ($dayLogs->isNotEmpty()) {
                $weekdayPresent[$iso] += $dayLogs->pluck('user_id')->unique()->count();
            }
        }

        $weekdayStats = [];
        foreach ($weekdayLabels as $iso => $shortName) {
            $occ = max(1, $weekdayOccurrences[$iso]);
            $avgPresent = $weekdayPresent[$iso] / $occ;
            $pct = $activeCount > 0 ? min(100, (int) round(($avgPresent / $activeCount) * 100)) : 0;

            $weekdayStats[] = [
                'label' => $shortName,
                'avg' => round($avgPresent, 1),
                'pct' => $pct,
            ];
        }

        // Conteo de incidencias por empleado (sin salida / remotas) en 30 días
        $incidentTracker = [];

        foreach ($byDate as $dateKey => $dayLogs) {
            $isToday = ($dateKey === $todayStr);
            foreach ($dayLogs->groupBy('user_id') as $userId => $empLogs) {
                $firstIn = $empLogs->firstWhere('type', 'in');
                if ($firstIn) {
                    $localTime = $firstIn->checked_at->copy()->timezone($tz);
                    $slot = (int) floor(($localTime->hour * 60 + $localTime->minute) / 30) * 30;
                    $arrivalBuckets[$slot] = ($arrivalBuckets[$slot] ?? 0) + 1;
                }

                $metrics = $this->computeDayMetrics($empLogs, $tz, $isToday);
                $userName = $empLogs->first()->user?->name ?? "Empleado #{$userId}";

                if (!isset($incidentTracker[$userId])) {
                    $incidentTracker[$userId] = [
                        'name' => $userName,
                        'missing_out' => 0,
                        'flagged' => 0,
                        'total' => 0,
                    ];
                }

                if ($metrics['status'] === 'Sin salida') {
                    $incidentTracker[$userId]['missing_out']++;
                    $incidentTracker[$userId]['total']++;
                }

                if ($metrics['has_flagged']) {
                    $incidentTracker[$userId]['flagged']++;
                    $incidentTracker[$userId]['total']++;
                }
            }
        }

        $arrivalHistogram = $this->buildHistogramSeries($arrivalBuckets);

        $irregularEmployees = collect($incidentTracker)
            ->filter(fn (array $row) => $row['total'] > 0)
            ->sortByDesc('total')
            ->take(5)
            ->values();

        // Conteo por método de registro (últimos 30 días)
        $methodLabels = self::methodLabels();
        $total30 = max(1, $attendances->count());
        $methodStats = $attendances->groupBy('method')
            ->map(function (Collection $items, $method) use ($methodLabels, $total30) {
                return [
                    'method' => $methodLabels[$method] ?? ($method ?: 'Otro'),
                    'count' => $items->count(),
                    'pct' => (int) round(($items->count() / $total30) * 100),
                ];
            })
            ->sortByDesc('count')
            ->values();

        $kpis = [
            'present_today' => $presentToday,
            'active_employees' => $activeCount,
            'avg_30_days' => $avg30Days,
            'att_rate_30' => $attRate30,
            'in_shift_now' => $inShiftNow,
            'outs_today' => $outsToday,
            'flagged_today' => $flaggedToday,
            'punches_today' => $totalPunchesToday,
            'total_punches_30' => $attendances->count(),
        ];

        return view('company.reports.index', compact(
            'company',
            'tz',
            'kpis',
            'dailySeries',
            'arrivalHistogram',
            'weekdayStats',
            'methodStats',
            'irregularEmployees'
        ));
    }

    /**
     * Pestaña Día: una fila por empleado con primera entrada, última salida, horas y estatus.
     */
    public function daily(Request $request): View
    {
        $company = $this->currentCompany();
        $tz = $this->timezone($company);
        $todayStr = now()->timezone($tz)->toDateString();

        $date = $this->sanitizeDate($request->query('date'), $todayStr);
        $branchId = $request->query('branch_id');

        $branches = Branch::where('company_id', $company->id)
            ->orderBy('name')
            ->get();

        [$startDb, $endDb] = $this->dbBounds($date, $date, $tz);

        $attQuery = Attendance::where('company_id', $company->id)
            ->whereBetween('checked_at', [$startDb, $endDb])
            ->with(['user:id,name,rfc,branch_id,is_active', 'branch:id,name'])
            ->orderBy('checked_at');

        if ($branchId) {
            $attQuery->where('branch_id', $branchId);
        }

        $attendances = $attQuery->get();

        $empQuery = User::where('company_id', $company->id)
            ->role('Empleado')
            ->with('branch:id,name')
            ->where(function ($q) use ($attendances) {
                $q->where('is_active', true);
                $punchUserIds = $attendances->pluck('user_id')->unique()->all();
                if (!empty($punchUserIds)) {
                    $q->orWhereIn('id', $punchUserIds);
                }
            })
            ->orderBy('name');

        if ($branchId) {
            $punchUserIds = $attendances->pluck('user_id')->unique()->all();
            $empQuery->where(function ($q) use ($branchId, $punchUserIds) {
                $q->where('branch_id', $branchId);
                if (!empty($punchUserIds)) {
                    $q->orWhereIn('id', $punchUserIds);
                }
            });
        }

        $employees = $empQuery->get();
        $isToday = ($date === $todayStr);

        $rows = $this->summarizeDayForEmployees($employees, $attendances, $date, $tz, $isToday);

        $summary = [
            'total_employees' => $rows->count(),
            'present' => $rows->filter(fn (array $r) => $r['punch_count'] > 0)->count(),
            'in_shift' => $rows->filter(fn (array $r) => $r['status'] === 'En turno')->count(),
            'missing_out' => $rows->filter(fn (array $r) => $r['status'] === 'Sin salida')->count(),
            'absent' => $rows->filter(fn (array $r) => $r['status'] === 'Sin registro')->count(),
            'total_hours' => $this->formatDuration((int) $rows->sum('worked_seconds')),
        ];

        return view('company.reports.daily', compact(
            'company',
            'tz',
            'date',
            'branchId',
            'branches',
            'rows',
            'summary'
        ));
    }

    /**
     * Pestaña Lista / Bitácora: auditoría completa de marcas con filtros y mapa GPS.
     */
    public function log(Request $request): View
    {
        $company = $this->currentCompany();
        $tz = $this->timezone($company);
        $nowLocal = now()->timezone($tz);

        $from = $this->sanitizeDate($request->query('from'), $nowLocal->copy()->subDays(6)->toDateString());
        $to = $this->sanitizeDate($request->query('to'), $nowLocal->toDateString());

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $branchId = $request->query('branch_id');
        $employeeId = $request->query('employee_id');
        $method = $request->query('method');
        $onlyFlagged = $request->boolean('only_flagged');

        $branches = Branch::where('company_id', $company->id)->orderBy('name')->get();
        $employees = User::where('company_id', $company->id)->role('Empleado')->orderBy('name')->get(['id', 'name']);

        [$startDb, $endDb] = $this->dbBounds($from, $to, $tz);

        $query = Attendance::where('company_id', $company->id)
            ->whereBetween('checked_at', [$startDb, $endDb])
            ->with(['user:id,name,rfc', 'branch:id,name'])
            ->orderByDesc('checked_at');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($employeeId) {
            $query->where('user_id', $employeeId);
        }

        if ($method) {
            $query->where('method', $method);
        }

        if ($onlyFlagged) {
            $query->where(function ($q) {
                $q->where('is_remote', true)
                    ->orWhere('is_within_geofence', false);
            });
        }

        $attendances = $query->paginate(30)->withQueryString();
        $methodLabels = self::methodLabels();

        return view('company.reports.log', compact(
            'company',
            'tz',
            'from',
            'to',
            'branchId',
            'employeeId',
            'method',
            'onlyFlagged',
            'branches',
            'employees',
            'attendances',
            'methodLabels'
        ));
    }

    /**
     * Exportar CSV: Resumen por empleado (ideal para nómina y RH).
     */
    public function exportSummary(Request $request): StreamedResponse
    {
        $company = $this->currentCompany();
        $tz = $this->timezone($company);
        $nowLocal = now()->timezone($tz);
        $todayStr = $nowLocal->toDateString();

        $from = $this->sanitizeDate($request->query('from'), $nowLocal->copy()->subDays(6)->toDateString());
        $to = $this->sanitizeDate($request->query('to'), $todayStr);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $branchId = $request->query('branch_id');
        [$startDb, $endDb] = $this->dbBounds($from, $to, $tz);

        $attQuery = Attendance::where('company_id', $company->id)
            ->whereBetween('checked_at', [$startDb, $endDb])
            ->orderBy('checked_at');

        if ($branchId) {
            $attQuery->where('branch_id', $branchId);
        }

        $attendances = $attQuery->get();

        $empQuery = User::where('company_id', $company->id)
            ->role('Empleado')
            ->with('branch:id,name')
            ->where(function ($q) use ($attendances) {
                $q->where('is_active', true);
                $ids = $attendances->pluck('user_id')->unique()->all();
                if (!empty($ids)) {
                    $q->orWhereIn('id', $ids);
                }
            })
            ->orderBy('name');

        if ($branchId) {
            $ids = $attendances->pluck('user_id')->unique()->all();
            $empQuery->where(function ($q) use ($branchId, $ids) {
                $q->where('branch_id', $branchId);
                if (!empty($ids)) {
                    $q->orWhereIn('id', $ids);
                }
            });
        }

        $employees = $empQuery->get();
        $byUser = $attendances->groupBy('user_id');

        $filename = "resumen-asistencia-{$from}-a-{$to}.csv";

        return response()->streamDownload(function () use ($employees, $byUser, $tz, $todayStr) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para abrir acentos y Ñ correctamente en Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Empleado',
                'RFC',
                'Sucursal',
                'Días asistidos',
                'Jornadas completas',
                'Días sin salida',
                'Horas (HH:MM)',
                'Horas (decimal)',
                'Checadas remotas / fuera rango',
                'Total de marcas',
                'Promedio % rostro',
            ]);

            foreach ($employees as $emp) {
                $empLogs = $byUser->get($emp->id, collect());
                $byDate = $empLogs->groupBy(fn (Attendance $a) => $a->checked_at->copy()->timezone($tz)->toDateString());

                $daysPresent = $byDate->count();
                $completeDays = 0;
                $missingOutDays = 0;
                $totalSeconds = 0;

                foreach ($byDate as $dateKey => $dayLogs) {
                    $metrics = $this->computeDayMetrics($dayLogs, $tz, $dateKey === $todayStr);
                    $totalSeconds += $metrics['worked_seconds'];
                    if ($metrics['status'] === 'Completo') {
                        $completeDays++;
                    } elseif ($metrics['status'] === 'Sin salida') {
                        $missingOutDays++;
                    }
                }

                $flaggedCount = $empLogs->filter(fn (Attendance $a) => $this->isFlagged($a))->count();
                $faceValues = $empLogs->pluck('confidence')->filter(fn ($v) => $v !== null);
                $avgFace = $faceValues->isNotEmpty() ? round($faceValues->avg(), 1) : '';

                fputcsv($out, [
                    $this->csvSafe($emp->name),
                    $this->csvSafe($emp->rfc ?? ''),
                    $this->csvSafe($emp->branch?->name ?? 'Sin sucursal'),
                    $daysPresent,
                    $completeDays,
                    $missingOutDays,
                    $this->formatDuration($totalSeconds),
                    round($totalSeconds / 3600, 2),
                    $flaggedCount,
                    $empLogs->count(),
                    $avgFace,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Exportar CSV: Detalle de cada marca (auditoría GPS y rostro).
     */
    public function exportDetail(Request $request): StreamedResponse
    {
        $company = $this->currentCompany();
        $tz = $this->timezone($company);
        $nowLocal = now()->timezone($tz);

        $from = $this->sanitizeDate($request->query('from'), $nowLocal->copy()->subDays(6)->toDateString());
        $to = $this->sanitizeDate($request->query('to'), $nowLocal->toDateString());

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $branchId = $request->query('branch_id');
        $employeeId = $request->query('employee_id');
        $method = $request->query('method');
        $onlyFlagged = $request->boolean('only_flagged');

        [$startDb, $endDb] = $this->dbBounds($from, $to, $tz);

        $query = Attendance::where('company_id', $company->id)
            ->whereBetween('checked_at', [$startDb, $endDb])
            ->with(['user:id,name,rfc', 'branch:id,name'])
            ->orderBy('checked_at');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($employeeId) {
            $query->where('user_id', $employeeId);
        }

        if ($method) {
            $query->where('method', $method);
        }

        if ($onlyFlagged) {
            $query->where(function ($q) {
                $q->where('is_remote', true)
                    ->orWhere('is_within_geofence', false);
            });
        }

        $methodLabels = self::methodLabels();
        $filename = "detalle-marcas-{$from}-a-{$to}.csv";

        return response()->streamDownload(function () use ($query, $tz, $methodLabels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Fecha',
                'Hora',
                'Empleado',
                'RFC',
                'Sucursal',
                'Tipo',
                'Método',
                'Latitud',
                'Longitud',
                'Precisión GPS (m)',
                'Distancia sucursal (m)',
                'Dentro de geocerca',
                'Remoto',
                'Coincidencia rostro (%)',
                'Notas',
            ]);

            $query->chunk(500, function (Collection $chunk) use ($out, $tz, $methodLabels) {
                foreach ($chunk as $att) {
                    $local = $att->checked_at->copy()->timezone($tz);
                    $withinLabel = match ($att->is_within_geofence) {
                        true => 'Sí',
                        false => 'No',
                        default => 'N/A',
                    };

                    fputcsv($out, [
                        $local->format('Y-m-d'),
                        $local->format('H:i:s'),
                        $this->csvSafe($att->user?->name ?? "Empleado #{$att->user_id}"),
                        $this->csvSafe($att->user?->rfc ?? ''),
                        $this->csvSafe($att->branch?->name ?? 'Sin sucursal'),
                        $att->type === 'in' ? 'Entrada' : 'Salida',
                        $this->csvSafe($methodLabels[$att->method] ?? ($att->method ?: 'Otro')),
                        $att->latitude ?? '',
                        $att->longitude ?? '',
                        $att->accuracy_meters ?? '',
                        $att->distance_meters ?? '',
                        $withinLabel,
                        $att->is_remote ? 'Sí' : 'No',
                        $att->confidence !== null ? round($att->confidence, 1) : '',
                        $this->csvSafe($att->notes ?? ''),
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function currentCompany(): Company
    {
        return Auth::user()->load('company')->company;
    }

    private function timezone(Company $company): string
    {
        return $company->timezone ?: config('app.timezone', 'America/Cancun');
    }

    private function dbBounds(string $fromDate, string $toDate, string $tz): array
    {
        $appTz = config('app.timezone', 'UTC');
        $start = Carbon::parse($fromDate, $tz)->startOfDay()->setTimezone($appTz);
        $end = Carbon::parse($toDate, $tz)->endOfDay()->setTimezone($appTz);

        return [$start, $end];
    }

    private function sanitizeDate(?string $value, string $fallback): string
    {
        if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $fallback;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function isFlagged(Attendance $att): bool
    {
        return (bool) $att->is_remote || ($att->is_within_geofence === false);
    }

    private function summarizeDayForEmployees(
        Collection $employees,
        Collection $dayAttendances,
        string $date,
        string $tz,
        bool $isToday
    ): Collection {
        $byUser = $dayAttendances->groupBy('user_id');

        return $employees->map(function (User $emp) use ($byUser, $tz, $isToday) {
            $logs = $byUser->get($emp->id, collect());

            if ($logs->isEmpty()) {
                return [
                    'employee' => $emp,
                    'branch_name' => $emp->branch?->name ?? 'Sin sucursal',
                    'first_in' => null,
                    'last_out' => null,
                    'worked_seconds' => 0,
                    'worked_formatted' => '00:00',
                    'punch_count' => 0,
                    'status' => 'Sin registro',
                    'has_flagged' => false,
                    'has_irregularity' => false,
                    'avg_confidence' => null,
                ];
            }

            $metrics = $this->computeDayMetrics($logs, $tz, $isToday);

            return [
                'employee' => $emp,
                'branch_name' => $logs->first()->branch?->name ?? $emp->branch?->name ?? 'Sin sucursal',
                'first_in' => $metrics['first_in'],
                'last_out' => $metrics['last_out'],
                'worked_seconds' => $metrics['worked_seconds'],
                'worked_formatted' => $this->formatDuration($metrics['worked_seconds']),
                'punch_count' => $logs->count(),
                'status' => $metrics['status'],
                'has_flagged' => $metrics['has_flagged'],
                'has_irregularity' => $metrics['has_irregularity'],
                'avg_confidence' => $metrics['avg_confidence'],
            ];
        })->values();
    }

    private function computeDayMetrics(Collection $logs, string $tz, bool $isToday): array
    {
        $sorted = $logs->sortBy('checked_at')->values();

        $firstIn = null;
        $lastOut = null;
        $openIn = null;
        $workedSeconds = 0;
        $hasIrregularity = false;
        $hasFlagged = false;

        foreach ($sorted as $att) {
            $local = $att->checked_at->copy()->timezone($tz);

            if ($this->isFlagged($att)) {
                $hasFlagged = true;
            }

            if ($att->type === 'in') {
                if ($firstIn === null) {
                    $firstIn = $local;
                }
                if ($openIn === null) {
                    $openIn = $local;
                } else {
                    // Entrada repetida sin salida intermedia
                    $hasIrregularity = true;
                }
            } else {
                $lastOut = $local;
                if ($openIn !== null) {
                    if ($local->greaterThan($openIn)) {
                        $workedSeconds += (int) $openIn->diffInSeconds($local);
                    }
                    $openIn = null;
                } else {
                    // Salida sin entrada previa
                    $hasIrregularity = true;
                }
            }
        }

        if ($openIn !== null) {
            $status = $isToday ? 'En turno' : 'Sin salida';
        } elseif ($firstIn === null && $lastOut !== null) {
            $status = 'Sin entrada';
        } else {
            $status = 'Completo';
        }

        $faceValues = $sorted->pluck('confidence')->filter(fn ($v) => $v !== null);

        return [
            'first_in' => $firstIn,
            'last_out' => $lastOut,
            'worked_seconds' => $workedSeconds,
            'status' => $status,
            'has_flagged' => $hasFlagged,
            'has_irregularity' => $hasIrregularity,
            'avg_confidence' => $faceValues->isNotEmpty() ? round($faceValues->avg(), 1) : null,
        ];
    }

    private function buildHistogramSeries(array $buckets): array
    {
        if (empty($buckets)) {
            return [];
        }

        ksort($buckets);
        $keys = array_keys($buckets);
        $minSlot = reset($keys);
        $maxSlot = end($keys);

        $series = [];
        // Si el rango cubre 12 h o menos, rellenar huecos para leer bien los picos
        if (($maxSlot - $minSlot) <= 720) {
            for ($slot = $minSlot; $slot <= $maxSlot; $slot += 30) {
                $series[] = [
                    'label' => sprintf('%02d:%02d', intdiv($slot, 60), $slot % 60),
                    'count' => $buckets[$slot] ?? 0,
                ];
            }
        } else {
            foreach ($buckets as $slot => $count) {
                $series[] = [
                    'label' => sprintf('%02d:%02d', intdiv($slot, 60), $slot % 60),
                    'count' => $count,
                ];
            }
        }

        return $series;
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    private function csvSafe(?string $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        return $str;
    }
}