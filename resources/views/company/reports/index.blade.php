<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Reportes de Asistencia · {{ $company->name }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Zona horaria: {{ $tz }} · {{ number_format($kpis['total_punches_30']) }} marcas en los últimos 30 días
                </p>
            </div>
            <a href="{{ route('company.dashboard') }}"
               class="px-3.5 py-2 text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">
                Volver al Panel
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('company.reports._tabs', ['active' => 'index'])

            {{-- TARJETAS KPI --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                    <p class="text-xs font-medium text-gray-500">Presentes hoy</p>
                    <div class="mt-2 flex items-baseline gap-1">
                        <span class="text-2xl font-bold text-gray-900">{{ $kpis['present_today'] }}</span>
                        <span class="text-sm text-gray-400">/ {{ $kpis['active_employees'] }}</span>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1">promedio 30 días: {{ $kpis['avg_30_days'] }}</p>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                    <p class="text-xs font-medium text-gray-500">En turno ahora</p>
                    <div class="mt-2 text-2xl font-bold text-indigo-700">{{ $kpis['in_shift_now'] }}</div>
                    <p class="text-[11px] text-gray-500 mt-1">sin marcar salida hoy</p>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                    <p class="text-xs font-medium text-gray-500">Salidas hoy</p>
                    <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $kpis['outs_today'] }}</div>
                    <p class="text-[11px] text-gray-500 mt-1">jornadas cerradas o parciales</p>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                    <p class="text-xs font-medium text-gray-500">Remotas / fuera rango</p>
                    <div class="mt-2 text-2xl font-bold {{ $kpis['flagged_today'] > 0 ? 'text-amber-600' : 'text-gray-900' }}">
                        {{ $kpis['flagged_today'] }}
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1">marcas señaladas hoy</p>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                    <p class="text-xs font-medium text-gray-500">Marcas hoy</p>
                    <div class="mt-2 text-2xl font-bold text-gray-900">{{ $kpis['punches_today'] }}</div>
                    <p class="text-[11px] text-gray-500 mt-1">entradas + salidas</p>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
                    <p class="text-xs font-medium text-gray-500">Asistencia 30 días</p>
                    @php
                        $attRate = $kpis['active_employees'] > 0
                            ? min(100, (int) round(($kpis['avg_30_days'] / $kpis['active_employees']) * 100))
                            : 0;
                    @endphp
                    <div class="mt-2 text-2xl font-bold text-blue-700">{{ $attRate }}%</div>
                    <p class="text-[11px] text-gray-500 mt-1">sobre plantilla activa</p>
                </div>
            </div>

            {{-- GRÁFICA PRINCIPAL: ÚLTIMOS 30 DÍAS --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800">Asistencia · últimos 30 días</h3>
                        <p class="text-xs text-gray-500">Empleados distintos con registro por día (Fase 2 agregará puntuales vs retardos).</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-gray-600">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-blue-600"></span> En sucursal
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Remoto / fuera de rango
                        </span>
                    </div>
                </div>

                <div class="h-64">
                    <canvas id="dailyChart"></canvas>
                </div>

                <details class="mt-4">
                    <summary class="text-xs font-semibold text-indigo-600 cursor-pointer hover:underline">
                        Ver datos diarios
                    </summary>
                    <div class="mt-3 overflow-x-auto max-h-60 border border-gray-100 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-gray-500 uppercase">
                                <tr>
                                    <th class="px-3 py-2 text-left">Fecha</th>
                                    <th class="px-3 py-2 text-right">En sucursal</th>
                                    <th class="px-3 py-2 text-right">Remoto / fuera</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach (array_reverse($dailySeries) as $row)
                                    <tr>
                                        <td class="px-3 py-1.5 font-mono">{{ $row['date'] }}</td>
                                        <td class="px-3 py-1.5 text-right">{{ $row['on_site'] }}</td>
                                        <td class="px-3 py-1.5 text-right text-amber-700">{{ $row['flagged'] }}</td>
                                        <td class="px-3 py-1.5 text-right font-semibold">{{ $row['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>

            {{-- 3 PANELES DE DIAGNÓSTICO --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- ¿A qué hora llegan? --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h3 class="text-sm font-bold text-gray-800">¿A qué hora llegan?</h3>
                    <p class="text-xs text-gray-500 mb-3">Primera entrada de cada día (bloques de 30 min)</p>
                    @if (empty($arrivalHistogram))
                        <p class="text-xs text-gray-400 text-center py-10">Aún no hay entradas registradas en los últimos 30 días.</p>
                    @else
                        <div class="h-52">
                            <canvas id="arrivalChart"></canvas>
                        </div>
                    @endif
                </div>

                {{-- Asistencia por día de la semana --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h3 class="text-sm font-bold text-gray-800">Asistencia por día</h3>
                    <p class="text-xs text-gray-500 mb-4">% promedio de plantilla activa presente</p>
                    <div class="space-y-3">
                        @foreach ($weekdayStats as $day)
                            <div class="flex items-center gap-3 text-xs">
                                <span class="w-8 font-medium text-gray-600">{{ $day['label'] }}</span>
                                <div class="flex-1 bg-gray-100 rounded-full h-3 overflow-hidden">
                                    <div class="bg-blue-600 h-3 rounded-full" style="width: {{ $day['pct'] }}%"></div>
                                </div>
                                <span class="w-10 text-right font-semibold text-gray-700">{{ $day['pct'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Métodos e incidencias --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-5">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800">Incidencias (sin salida / remotas)</h3>
                        <p class="text-xs text-gray-500 mb-3">Últimos 30 días</p>
                        @if ($irregularEmployees->isEmpty())
                            <p class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
                                Sin días incompletos ni checadas remotas en este periodo.
                            </p>
                        @else
                            <div class="space-y-2.5">
                                @foreach ($irregularEmployees as $item)
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="truncate font-medium text-gray-700">{{ $item['name'] }}</span>
                                        <span class="whitespace-nowrap px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">
                                            {{ $item['total'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="border-t border-gray-100 pt-4">
                        <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wide mb-2.5">Por método de registro</h4>
                        @if ($methodStats->isEmpty())
                            <p class="text-xs text-gray-400">Sin registros aún.</p>
                        @else
                            <div class="space-y-2">
                                @foreach ($methodStats as $m)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-gray-600">{{ $m['method'] }}</span>
                                        <span class="font-semibold text-gray-800">{{ $m['count'] }} ({{ $m['pct'] }}%)</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dailySeries = @json($dailySeries);
            const arrivalData = @json($arrivalHistogram);

            const dailyCtx = document.getElementById('dailyChart');
            if (dailyCtx) {
                new Chart(dailyCtx, {
                    type: 'bar',
                    data: {
                        labels: dailySeries.map(d => d.label),
                        datasets: [
                            {
                                label: 'En sucursal',
                                data: dailySeries.map(d => d.on_site),
                                backgroundColor: '#2563eb',
                                borderRadius: 3,
                            },
                            {
                                label: 'Remoto / fuera de rango',
                                data: dailySeries.map(d => d.flagged),
                                backgroundColor: '#f59e0b',
                                borderRadius: 3,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { stacked: true, grid: { display: false }, ticks: { maxTicksLimit: 10 } },
                            y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
                        },
                    },
                });
            }

            const arrivalCtx = document.getElementById('arrivalChart');
            if (arrivalCtx && arrivalData.length > 0) {
                new Chart(arrivalCtx, {
                    type: 'bar',
                    data: {
                        labels: arrivalData.map(b => b.label),
                        datasets: [{
                            label: 'Entradas',
                            data: arrivalData.map(b => b.count),
                            backgroundColor: '#3b82f6',
                            borderRadius: 4,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                        },
                    },
                });
            }
        });
    </script>
</x-app-layout>