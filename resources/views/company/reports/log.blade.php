<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Lista y Bitácora · {{ $company->name }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Auditoría de marcas con GPS, geocerca y rostro · Zona horaria: {{ $tz }}</p>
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
                'active' => 'log',
                'exportFrom' => $from,
                'exportTo' => $to,
                'exportBranchId' => $branchId,
            ])

            {{-- FILTROS --}}
            <form method="GET" action="{{ route('company.reports.log') }}"
                  class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div>
                    <label for="from" class="block text-xs font-medium text-gray-600 mb-1">Desde</label>
                    <input type="date" id="from" name="from" value="{{ $from }}"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="to" class="block text-xs font-medium text-gray-600 mb-1">Hasta</label>
                    <input type="date" id="to" name="to" value="{{ $to }}"
                           class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="branch_id" class="block text-xs font-medium text-gray-600 mb-1">Sucursal</label>
                    <select id="branch_id" name="branch_id"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todas</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="employee_id" class="block text-xs font-medium text-gray-600 mb-1">Empleado</label>
                    <select id="employee_id" name="employee_id"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($employeeId == $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="method" class="block text-xs font-medium text-gray-600 mb-1">Método</label>
                    <select id="method" name="method"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos</option>
                        @foreach ($methodLabels as $key => $label)
                            <option value="{{ $key }}" @selected($method === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-2">
                    <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                        <input type="checkbox" name="only_flagged" value="1" @checked($onlyFlagged)
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        Solo remotas / fuera rango
                    </label>
                    <button type="submit"
                            class="w-full px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                        Aplicar
                    </button>
                </div>
            </form>

            {{-- TABLA DE AUDITORÍA --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Fecha / Hora</th>
                                <th class="px-4 py-3 text-left">Empleado</th>
                                <th class="px-4 py-3 text-left">Tipo</th>
                                <th class="px-4 py-3 text-left">Sucursal / Método</th>
                                <th class="px-4 py-3 text-left">Ubicación GPS</th>
                                <th class="px-4 py-3 text-center">Rostro</th>
                                <th class="px-4 py-3 text-left">Notas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($attendances as $att)
                                @php $local = $att->checked_at->copy()->timezone($tz); @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 whitespace-nowrap font-mono text-xs">
                                        <div class="font-semibold text-gray-900">{{ $local->format('Y-m-d') }}</div>
                                        <div class="text-gray-500">{{ $local->format('h:i:s A') }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $att->user?->name ?? "Empleado #{$att->user_id}" }}</div>
                                        @if ($att->user?->rfc)
                                            <div class="text-xs font-mono text-gray-500">{{ $att->user->rfc }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ $att->type === 'in' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $att->type === 'in' ? 'ENTRADA' : 'SALIDA' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <div class="font-medium text-gray-800">{{ $att->branch?->name ?? 'Sin sucursal' }}</div>
                                        <div class="text-gray-500">{{ $methodLabels[$att->method] ?? ($att->method ?: 'Otro') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        @if ($att->latitude !== null && $att->longitude !== null)
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <a href="https://www.google.com/maps?q={{ $att->latitude }},{{ $att->longitude }}"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="text-indigo-600 font-semibold hover:underline">
                                                    Ver mapa
                                                </a>
                                                @if ($att->distance_meters !== null)
                                                    <span class="text-gray-500">({{ $att->distance_meters }} m)</span>
                                                @endif
                                            </div>
                                            @if ($att->is_remote)
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 text-[10px] font-semibold rounded bg-indigo-100 text-indigo-800">Remoto</span>
                                            @elseif ($att->is_within_geofence === false)
                                                <span class="inline-block mt-0.5 px-1.5 py-0.5 text-[10px] font-semibold rounded bg-red-100 text-red-800">Fuera de geocerca</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">Sin GPS</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center text-xs whitespace-nowrap">
                                        @if ($att->confidence !== null)
                                            <span class="font-semibold text-emerald-700">{{ round($att->confidence) }}%</span>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-600 max-w-xs">
                                        {{ $att->notes ?: '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                        No hay registros en este rango de fechas con los filtros actuales.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-gray-100">
                    {{ $attendances->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>