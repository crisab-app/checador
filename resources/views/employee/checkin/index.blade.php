<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-lg text-gray-800 leading-tight">
                    Checador Móvil
                </h2>
                <p class="text-xs text-gray-500">
                    {{ $employee->company->name }} &middot; {{ $branch?->name ?? 'Sin sucursal fija' }}
                </p>
            </div>
            <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $employee->allow_remote_checkin ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-700' }}">
                {{ $employee->allow_remote_checkin ? 'Campo / Remoto' : 'Geocerca' }}
            </span>
        </div>
    </x-slot>

    <div class="py-6 px-4">
        <div class="max-w-md mx-auto space-y-5">

            {{-- TARJETA PRINCIPAL: RELOJ + ESTADO GPS + BOTÓN --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 text-center space-y-5">
                <div>
                    <p class="text-sm font-medium text-gray-500">{{ $employee->name }}</p>
                    <div id="live-clock" class="text-4xl font-bold font-mono tracking-tight text-gray-900 mt-1">
                        --:--:--
                    </div>
                    <p id="live-date" class="text-xs text-gray-400 capitalize mt-1"></p>
                </div>

                {{-- ESTADO DEL GPS --}}
                <div id="gps-box" class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-gray-700">Ubicación GPS</span>
                        <button type="button" id="btn-refresh-gps" class="text-indigo-600 font-semibold hover:underline">
                            Actualizar
                        </button>
                    </div>
                    <p id="gps-status" class="text-gray-600">Obteniendo tu ubicación...</p>
                    <p id="gps-distance" class="text-gray-500 hidden"></p>
                </div>

                {{-- MENSAJES DE RESPUESTA --}}
                <div id="feedback-box" class="hidden p-3.5 rounded-xl text-sm font-medium text-left"></div>

                {{-- NOTA OPCIONAL --}}
                <div class="text-left">
                    <label for="notes" class="block text-xs font-medium text-gray-600 mb-1">
                        Nota opcional (ej. cliente o visita en campo)
                    </label>
                    <input
                        id="notes"
                        type="text"
                        maxlength="255"
                        placeholder="Opcional..."
                        class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                </div>

                {{-- BOTÓN GRANDE DE CHECADO --}}
                <button
                    type="button"
                    id="btn-checkin"
                    disabled
                    class="w-full py-4 px-6 rounded-2xl text-white font-bold text-lg shadow-md transition active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed {{ $nextType === 'in' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700' }}"
                >
                    {{ $nextType === 'in' ? 'Registrar ENTRADA' : 'Registrar SALIDA' }}
                </button>
            </div>

            {{-- HISTORIAL DE HOY --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
                <h3 class="text-sm font-bold text-gray-800 mb-3">Tus registros de hoy</h3>

                @if($todayAttendances->isEmpty())
                    <p class="text-xs text-gray-500 text-center py-4">
                        Aún no tienes checadas registradas hoy.
                    </p>
                @else
                    <ul class="divide-y divide-gray-100">
                        @foreach($todayAttendances as $att)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 text-xs font-bold rounded-full {{ $att->type === 'in' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $att->type === 'in' ? 'ENTRADA' : 'SALIDA' }}
                                        </span>
                                        <span class="text-sm font-mono font-semibold text-gray-800">
                                            {{ $att->checked_at->format('h:i:s A') }}
                                        </span>
                                    </div>
                                    @if($att->notes)
                                        <p class="text-xs text-gray-500 mt-1">{{ $att->notes }}</p>
                                    @endif
                                </div>

                                <div class="text-right text-xs text-gray-500">
                                    @if($att->is_remote)
                                        <span class="text-indigo-600 font-semibold">Remoto</span>
                                    @elseif($att->distance_meters !== null)
                                        <span>{{ $att->distance_meters }} m</span>
                                    @else
                                        <span>{{ $att->method }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const branchLat = @json($branch?->latitude);
            const branchLng = @json($branch?->longitude);
            const branchRadius = @json($branch?->geofence_radius_meters ?? 100);
            const requireGeofence = @json((bool) ($branch?->require_geofence ?? false));
            const allowRemote = @json((bool) $employee->allow_remote_checkin);
            const storeUrl = @json(route('employee.checkin.store'));
            const csrfToken = @json(csrf_token());

            const clockEl = document.getElementById('live-clock');
            const dateEl = document.getElementById('live-date');
            const gpsStatusEl = document.getElementById('gps-status');
            const gpsDistanceEl = document.getElementById('gps-distance');
            const gpsBoxEl = document.getElementById('gps-box');
            const feedbackBox = document.getElementById('feedback-box');
            const btnCheckIn = document.getElementById('btn-checkin');
            const btnRefreshGps = document.getElementById('btn-refresh-gps');
            const notesInput = document.getElementById('notes');

            let currentCoords = null;

            // 1. Reloj en vivo
            function updateClock() {
                const now = new Date();
                clockEl.textContent = now.toLocaleTimeString('es-MX', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                });
                dateEl.textContent = now.toLocaleDateString('es-MX', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });
            }
            updateClock();
            setInterval(updateClock, 1000);

            // 2. Fórmula Haversine en cliente (solo informativa; el servidor siempre valida)
            function haversineMeters(lat1, lon1, lat2, lon2) {
                const R = 6371000;
                const toRad = (deg) => deg * Math.PI / 180;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 +
                          Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                          Math.sin(dLon / 2) ** 2;
                return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
            }

            // 3. Obtener GPS
            function requestLocation() {
                btnCheckIn.disabled = true;
                gpsStatusEl.textContent = 'Obteniendo tu ubicación...';
                gpsDistanceEl.classList.add('hidden');
                gpsBoxEl.className = 'p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs space-y-1';

                if (!navigator.geolocation) {
                    gpsStatusEl.textContent = 'Tu navegador no soporta geolocalización.';
                    gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        currentCoords = {
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude,
                            accuracy_meters: Math.round(pos.coords.accuracy)
                        };

                        gpsStatusEl.textContent = `GPS listo (precisión ±${currentCoords.accuracy_meters} m).`;

                        if (branchLat !== null && branchLng !== null) {
                            const dist = haversineMeters(
                                currentCoords.latitude,
                                currentCoords.longitude,
                                branchLat,
                                branchLng
                            );
                            const within = dist <= branchRadius;

                            gpsDistanceEl.classList.remove('hidden');

                            if (within) {
                                gpsDistanceEl.textContent = `Dentro de geocerca: a ${dist} m de tu sucursal (límite ${branchRadius} m).`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-left text-xs space-y-1';
                                btnCheckIn.disabled = false;
                            } else if (allowRemote) {
                                gpsDistanceEl.textContent = `A ${dist} m de tu sucursal. Se registrará como checado remoto.`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-left text-xs space-y-1';
                                btnCheckIn.disabled = false;
                            } else if (requireGeofence) {
                                gpsDistanceEl.textContent = `Fuera de rango: estás a ${dist} m (límite ${branchRadius} m). Acércate a tu sucursal.`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                                btnCheckIn.disabled = true;
                            } else {
                                gpsDistanceEl.textContent = `A ${dist} m de tu sucursal.`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-left text-xs space-y-1';
                                btnCheckIn.disabled = false;
                            }
                        } else {
                            btnCheckIn.disabled = false;
                        }
                    },
                    (err) => {
                        let msg = 'No se pudo obtener tu ubicación.';
                        if (err.code === 1) msg = 'Permiso de ubicación denegado. Actívalo en tu navegador y toca "Actualizar".';
                        if (err.code === 2) msg = 'Señal GPS no disponible. Intenta en un lugar con mejor recepción.';
                        if (err.code === 3) msg = 'Tiempo de espera agotado al buscar GPS. Toca "Actualizar".';

                        gpsStatusEl.textContent = msg;
                        gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                        btnCheckIn.disabled = true;
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 0
                    }
                );
            }

            btnRefreshGps.addEventListener('click', requestLocation);
            requestLocation();

            // 4. Enviar checada
            function showFeedback(ok, text) {
                feedbackBox.textContent = text;
                feedbackBox.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-red-50', 'border-red-200', 'text-red-800', 'border');
                if (ok) {
                    feedbackBox.classList.add('bg-emerald-50', 'border', 'border-emerald-200', 'text-emerald-800');
                } else {
                    feedbackBox.classList.add('bg-red-50', 'border', 'border-red-200', 'text-red-800');
                }
            }

            btnCheckIn.addEventListener('click', async () => {
                if (!currentCoords) {
                    showFeedback(false, 'Primero debemos obtener tu ubicación GPS.');
                    return;
                }

                btnCheckIn.disabled = true;
                const originalText = btnCheckIn.textContent;
                btnCheckIn.textContent = 'Registrando...';

                try {
                    const res = await fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            latitude: currentCoords.latitude,
                            longitude: currentCoords.longitude,
                            accuracy_meters: currentCoords.accuracy_meters,
                            notes: notesInput.value.trim() || null
                        })
                    });

                    const data = await res.json();

                    if (res.ok && data.ok) {
                        showFeedback(true, `${data.message} (${data.time})`);
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        showFeedback(false, data.message || 'No se pudo registrar la checada.');
                        btnCheckIn.textContent = originalText;
                        btnCheckIn.disabled = false;
                    }
                } catch (e) {
                    showFeedback(false, 'Error de conexión. Verifica tu internet e intenta de nuevo.');
                    btnCheckIn.textContent = originalText;
                    btnCheckIn.disabled = false;
                }
            });
        });
    </script>
</x-app-layout>