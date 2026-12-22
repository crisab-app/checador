<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Asistencia por Día · {{ $company->name }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Resumen por empleado · Zona horaria: {{ $tz }}</p>
            </div>
            <a href="{{ route('company.dashboard') }}"
               class="px-3.5 py-2 text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">
                Volver al Panel
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @include('company.reports._tabs', [
                'active' => 'daily',
                'exportFrom' => $date,
                'exportTo' => $date,
                'exportBranchId' => $branchId,
            ])

            {{-- FILTROS --}}
            <form method="GET" action="{{ route('company.reports.daily') }}"
                  class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-5 flex flex-wrap items-end gap-4">
                <div>
                    <label for="date" class="block text-xs font-medium text-gray-600 mb-1">Fecha</label>
                    <input type="date" id="date" name="date" value="{{ $date }}"
                           class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div class="min-w-[200px]">
                    <label for="branch_id" class="block text-xs font-medium text-gray-600 mb-1">Sucursal</label>
                    <select id="branch_id" name="branch_id"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todas las sucursales</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                    Filtrar
                </button>
            </form>

            {{-- RESUMEN RÁPIDO --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
                <div class="bg-white rounded-xl border border-gray-200 p-3 text-center">
                    <div class="text-lg font-bold text-gray-900">{{ $summary['present'] }} / {{ $summary['total_employees'] }}</div>
                    <div class="text-[11px] text-gray-500">Presentes</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-3 text-center">
                    <div class="text-lg font-bold text-indigo-700">{{ $summary['in_shift'] }}</div>
                    <div class="text-[11px] text-gray-500">En turno</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-3 text-center">
                    <div class="text-lg font-bold text-amber-600">{{ $summary['missing_out'] }}</div>
                    <div class="text-[11px] text-gray-500">Sin salida</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-3 text-center">
                    <div class="text-lg font-bold text-gray-500">{{ $summary['absent'] }}</div>
                    <div class="text-[11px] text-gray-500">Sin registro</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-3 text-center col-span-2 sm:col-span-1">
                    <div class="text-lg font-bold font-mono text-emerald-700">{{ $summary['total_hours'] }}</div>
                    <div class="text-[11px] text-gray-500">Horas totales</div>
                </div>
            </div>

            {{-- TABLA POR EMPLEADO --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Empleado</th>
                                <th class="px-4 py-3 text-left">Sucursal</th>
                                <th class="px-4 py-3 text-center">Primera entrada</th>
                                <th class="px-4 py-3 text-center">Última salida</th>
                                <th class="px-4 py-3 text-center">Horas</th>
                                <th class="px-4 py-3 text-center">Rostro prom.</th>
                                <th class="px-4 py-3 text-left">Estatus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($rows as $row)
                                @php
                                    $statusClass = match ($row['status']) {
                                        'Completo' => 'bg-emerald-100 text-emerald-800',
                                        'En turno' => 'bg-indigo-100 text-indigo-800',
                                        'Sin salida', 'Sin entrada' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $row['employee']->name }}</div>
                                        @if ($row['employee']->rfc)
                                            <div class="text-xs font-mono text-gray-500">{{ $row['employee']->rfc }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $row['branch_name'] }}</td>
                                    <td class="px-4 py-3 text-center font-mono">
                                        {{ $row['first_in'] ? $row['first_in']->format('h:i A') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono">
                                        {{ $row['last_out'] ? $row['last_out']->format('h:i A') : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-mono font-semibold text-gray-800">
                                        {{ $row['punch_count'] > 0 ? $row['worked_formatted'] : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs">
                                        {{ $row['avg_confidence'] !== null ? round($row['avg_confidence']) . '%' : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $statusClass }}">
                                                {{ $row['status'] }}
                                            </span>
                                            @if ($row['has_flagged'])
                                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-red-50 text-red-700 border border-red-200">
                                                    Remoto / GPS
                                                </span>
                                            @endif
                                            @if ($row['has_irregularity'])
                                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200" title="Marcas consecutivas del mismo tipo">
                                                    Revisar marcas
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        No hay empleados para los filtros seleccionados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>