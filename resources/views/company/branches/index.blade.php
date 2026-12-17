<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Sucursales y Geocercas GPS
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    Define los puntos autorizados donde los empleados pueden registrar asistencia.
                </p>
            </div>
            <a href="{{ route('company.dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900 underline">
                ← Volver al panel
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Formulario Nueva Sucursal --}}
            <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-semibold text-gray-800">Registrar Nueva Sucursal</h3>
                    <button type="button" id="btn-get-gps"
                        class="px-3 py-1.5 bg-emerald-600 text-white text-xs font-medium rounded-md hover:bg-emerald-700">
                        Usar mi ubicación GPS actual
                    </button>
                </div>

                <form method="POST" action="{{ route('company.branches.store') }}" class="p-6 space-y-4">
                    @csrf
                    <p id="gps-status" class="text-xs hidden"></p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="name" value="Nombre de la Sucursal *" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                                placeholder="Ej. Matriz Cancún" :value="old('name')" required />
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="address" value="Dirección de referencia" />
                            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full"
                                placeholder="Calle, Colonia, Ciudad" :value="old('address')" />
                        </div>

                        <div>
                            <x-input-label for="latitude" value="Latitud *" />
                            <x-text-input id="latitude" name="latitude" type="text" class="mt-1 block w-full font-mono"
                                placeholder="Ej. 21.16190800" :value="old('latitude')" required />
                            <x-input-error :messages="$errors->get('latitude')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="longitude" value="Longitud *" />
                            <x-text-input id="longitude" name="longitude" type="text" class="mt-1 block w-full font-mono"
                                placeholder="Ej. -86.85152790" :value="old('longitude')" required />
                            <x-input-error :messages="$errors->get('longitude')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="geofence_radius_meters" value="Radio permitido (metros) *" />
                            <x-text-input id="geofence_radius_meters" name="geofence_radius_meters" type="number"
                                min="15" max="5000" class="mt-1 block w-full"
                                :value="old('geofence_radius_meters', 100)" required />
                            <p class="text-xs text-gray-500 mt-1">Recomendado: entre 50 y 150 metros.</p>
                        </div>

                        <div class="flex items-center pt-6">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="require_geofence" value="1" checked
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="text-sm text-gray-700 font-medium">Exigir geocerca GPS obligatoria</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>Guardar Sucursal</x-primary-button>
                    </div>
                </form>
            </div>

            {{-- Listado de Sucursales --}}
            <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden p-6">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 uppercase text-xs">
                            <th class="py-2">Sucursal</th>
                            <th class="py-2">Coordenadas</th>
                            <th class="py-2">Geocerca</th>
                            <th class="py-2">Estado</th>
                            <th class="py-2 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($branches as $branch)
                            <tr>
                                <td class="py-3 font-medium text-gray-900">
                                    {{ $branch->name }}
                                    <div class="text-xs text-gray-500">{{ $branch->address }}</div>
                                </td>
                                <td class="py-3 font-mono text-xs text-gray-700">
                                    {{ $branch->latitude }}, {{ $branch->longitude }}
                                </td>
                                <td class="py-3 text-xs">
                                    {{ $branch->geofence_radius_meters }} m
                                    @if ($branch->require_geofence)
                                        <span class="ml-1 px-2 py-0.5 bg-indigo-50 text-indigo-700 rounded-full">Obligatoria</span>
                                    @else
                                        <span class="ml-1 px-2 py-0.5 bg-gray-100 text-gray-600 rounded-full">Opcional</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if ($branch->is_active)
                                        <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Activa</span>
                                    @else
                                        <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Inactiva</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <form method="POST" action="{{ route('company.branches.toggle', $branch) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1 text-xs rounded-md bg-gray-100 hover:bg-gray-200 text-gray-800">
                                            {{ $branch->is_active ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-gray-500">
                                    Aún no hay sucursales registradas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('btn-get-gps').addEventListener('click', () => {
            const status = document.getElementById('gps-status');
            if (!navigator.geolocation) {
                status.textContent = 'Tu navegador no soporta geolocalización.';
                status.className = 'text-xs text-red-600';
                return;
            }

            status.textContent = 'Obteniendo coordenadas con alta precisión...';
            status.className = 'text-xs text-indigo-700';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    document.getElementById('latitude').value = pos.coords.latitude.toFixed(8);
                    document.getElementById('longitude').value = pos.coords.longitude.toFixed(8);
                    status.textContent = `Ubicación capturada (precisión aproximada: ${Math.round(pos.coords.accuracy)} metros).`;
                    status.className = 'text-xs text-emerald-700 font-medium';
                },
                (err) => {
                    status.textContent = 'No se pudo obtener el GPS: ' + err.message;
                    status.className = 'text-xs text-red-600';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    </script>
</x-app-layout>