<x-app-layout>
    @php
        $requiresGeofence = $requiresGeofence
            ?? (!$employee->allow_remote_checkin && (!$branch || (bool) $branch->require_geofence));

        $modeBadgeText = $employee->allow_remote_checkin
            ? 'Campo / Remoto'
            : ($requiresGeofence ? 'Geocerca' : 'Geocerca opcional');

        $modeBadgeClass = $requiresGeofence
            ? 'bg-gray-100 text-gray-700'
            : 'bg-indigo-100 text-indigo-800';
    @endphp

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
            <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $modeBadgeClass }}">
                {{ $modeBadgeText }}
            </span>
        </div>
    </x-slot>

    <div class="py-6 px-4">
        <div class="max-w-md mx-auto space-y-5">

            {{-- TARJETA PRINCIPAL: RELOJ + CÁMARA FACIAL + GPS + BOTÓN --}}
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 text-center space-y-5">
                <div>
                    <p class="text-sm font-medium text-gray-500">{{ $employee->name }}</p>
                    <div id="live-clock" class="text-4xl font-bold font-mono tracking-tight text-gray-900 mt-1">
                        --:--:--
                    </div>
                    <p id="live-date" class="text-xs text-gray-400 capitalize mt-1"></p>
                </div>

                {{-- VERIFICACIÓN FACIAL --}}
                @if($hasFaceDescriptor)
                    <div id="face-box" class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-gray-700">Verificación Facial</span>
                            <button type="button" id="btn-retry-face" class="hidden text-indigo-600 font-semibold hover:underline">
                                Reintentar
                            </button>
                        </div>

                        <div id="camera-wrapper" class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-black">
                            <video id="face-video" autoplay muted playsinline class="w-full h-full object-cover scale-x-[-1]"></video>
                        </div>

                        <p id="face-status" class="text-gray-600">Cargando modelos de reconocimiento facial...</p>
                    </div>
                @else
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-left text-xs text-amber-800">
                        Aún no tienes rostro registrado en tu expediente.
                        {{ $requiresGeofence ? 'Esta checada se validará únicamente con GPS.' : 'Podrás registrar tu entrada y salida sin validación facial.' }}
                    </div>
                @endif

                {{-- ESTADO DEL GPS --}}
                <div id="gps-box" class="p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-gray-700">
                            Ubicación GPS {{ $requiresGeofence ? '(obligatoria)' : '(opcional)' }}
                        </span>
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
                                    @if($att->confidence)
                                        <div class="text-[11px] text-emerald-600 font-medium">Rostro {{ round($att->confidence) }}%</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

        </div>
    </div>

    @if($hasFaceDescriptor)
        <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js"></script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const MAX_GPS_ACCURACY_METERS = 200;

            const hasBranch = @json((bool) $branch);
            const branchName = @json($branch?->name ?? 'tu sucursal');
            const branchLat = @json($branch?->latitude !== null ? (float) $branch->latitude : null);
            const branchLng = @json($branch?->longitude !== null ? (float) $branch->longitude : null);
            const branchRadius = @json((int) ($branch?->geofence_radius_meters ?: 100));
            const requiresGeofence = @json((bool) $requiresGeofence);
            const allowRemote = @json((bool) $employee->allow_remote_checkin);
            const hasFaceDescriptor = @json($hasFaceDescriptor);
            const employeeDescriptor = @json($hasFaceDescriptor ? $employee->face_descriptor : null);
            const employeeId = @json((string) $employee->id);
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
            let gpsReady = false;
            let gpsFallbackTimer = null;
            let faceVerified = !hasFaceDescriptor;
            let faceConfidence = null;

            function syncButtonState() {
                btnCheckIn.disabled = !(gpsReady && faceVerified);
            }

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

            // 2. Fórmula Haversine en cliente
            function haversineMeters(lat1, lon1, lat2, lon2) {
                const R = 6371000;
                const toRad = (deg) => deg * Math.PI / 180;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 +
                          Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                          Math.sin(dLon / 2) ** 2;
                const clampedA = Math.min(1, Math.max(0, a));
                return Math.round(R * 2 * Math.atan2(Math.sqrt(clampedA), Math.sqrt(1 - clampedA)));
            }

            // 3. Obtener GPS
            function requestLocation() {
                if (gpsFallbackTimer) {
                    clearTimeout(gpsFallbackTimer);
                    gpsFallbackTimer = null;
                }

                currentCoords = null;
                gpsReady = false;
                syncButtonState();
                gpsDistanceEl.classList.add('hidden');
                gpsBoxEl.className = 'p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs space-y-1';

                // Si la geocerca es obligatoria, validar configuración de sucursal primero
                if (requiresGeofence && !hasBranch) {
                    gpsStatusEl.textContent = 'No tienes una sucursal asignada. Solicita a tu administrador asignarte una sucursal o habilitar el checado sin geocerca.';
                    gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                    return;
                }

                if (requiresGeofence && (branchLat === null || branchLng === null)) {
                    gpsStatusEl.textContent = `La sucursal ${branchName} aún no tiene coordenadas GPS configuradas. Contacta a tu administrador.`;
                    gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                    return;
                }

                if (!navigator.geolocation) {
                    if (requiresGeofence) {
                        gpsStatusEl.textContent = 'Tu navegador no soporta geolocalización.';
                        gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                        gpsReady = false;
                    } else {
                        gpsStatusEl.textContent = 'Tu navegador no soporta GPS, pero puedes registrar tu entrada o salida sin geocerca.';
                        gpsBoxEl.className = 'p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-left text-xs space-y-1';
                        gpsReady = true;
                    }
                    syncButtonState();
                    return;
                }

                gpsStatusEl.textContent = requiresGeofence
                    ? 'Obteniendo tu ubicación...'
                    : 'Obteniendo tu ubicación opcional...';

                // En modo opcional, no dejar esperando al empleado si el GPS tarda en responder
                if (!requiresGeofence) {
                    gpsFallbackTimer = setTimeout(() => {
                        if (!currentCoords) {
                            gpsReady = true;
                            gpsStatusEl.textContent = 'Ubicación opcional aún cargando. Puedes checar ahora o esperar unos segundos para adjuntar GPS.';
                            gpsBoxEl.className = 'p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-left text-xs space-y-1';
                            syncButtonState();
                        }
                    }, 3500);
                }

                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (gpsFallbackTimer) {
                            clearTimeout(gpsFallbackTimer);
                            gpsFallbackTimer = null;
                        }

                        currentCoords = {
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude,
                            accuracy_meters: Math.round(pos.coords.accuracy)
                        };

                        gpsStatusEl.textContent = `GPS listo (precisión ±${currentCoords.accuracy_meters} m).`;

                        // Bloquear lecturas demasiado imprecisas cuando la geocerca es obligatoria
                        if (requiresGeofence && currentCoords.accuracy_meters > MAX_GPS_ACCURACY_METERS) {
                            gpsDistanceEl.classList.remove('hidden');
                            gpsDistanceEl.textContent = `Señal GPS muy imprecisa (±${currentCoords.accuracy_meters} m; máximo ${MAX_GPS_ACCURACY_METERS} m). Activa ubicación exacta en tu celular y toca "Actualizar".`;
                            gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                            gpsReady = false;
                            syncButtonState();
                            return;
                        }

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
                                gpsDistanceEl.textContent = `Dentro de geocerca: a ${dist} m de ${branchName} (límite ${branchRadius} m).`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-left text-xs space-y-1';
                                gpsReady = true;
                            } else if (requiresGeofence) {
                                gpsDistanceEl.textContent = `Fuera de rango: estás a ${dist} m de ${branchName} (límite ${branchRadius} m). Acércate a tu sucursal.`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                                gpsReady = false;
                            } else if (allowRemote) {
                                gpsDistanceEl.textContent = `A ${dist} m de ${branchName}. Se registrará como checado remoto.`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-left text-xs space-y-1';
                                gpsReady = true;
                            } else {
                                gpsDistanceEl.textContent = `A ${dist} m de ${branchName} (geocerca opcional; se guardará tu ubicación).`;
                                gpsBoxEl.className = 'p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-left text-xs space-y-1';
                                gpsReady = true;
                            }
                        } else {
                            // Solo se llega aquí cuando requiresGeofence es false
                            gpsBoxEl.className = 'p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-left text-xs space-y-1';
                            gpsReady = true;
                        }

                        syncButtonState();
                    },
                    (err) => {
                        if (gpsFallbackTimer) {
                            clearTimeout(gpsFallbackTimer);
                            gpsFallbackTimer = null;
                        }

                        let msg = 'No se pudo obtener tu ubicación.';
                        if (err.code === 1) msg = 'Permiso de ubicación denegado.';
                        if (err.code === 2) msg = 'Señal GPS no disponible.';
                        if (err.code === 3) msg = 'Tiempo de espera agotado al buscar GPS.';

                        if (requiresGeofence) {
                            gpsStatusEl.textContent = `${msg} Actívala en tu dispositivo y toca "Actualizar".`;
                            gpsBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-1';
                            gpsReady = false;
                        } else {
                            gpsStatusEl.textContent = `${msg} Puedes registrar tu entrada o salida sin ubicación GPS.`;
                            gpsBoxEl.className = 'p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-left text-xs space-y-1';
                            gpsReady = true;
                        }

                        syncButtonState();
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: requiresGeofence ? 15000 : 10000,
                        maximumAge: 0
                    }
                );
            }

            btnRefreshGps.addEventListener('click', requestLocation);
            requestLocation();

            // 4. Verificación facial con cámara frontal
            if (hasFaceDescriptor && Array.isArray(employeeDescriptor)) {
                const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
                const faceBoxEl = document.getElementById('face-box');
                const faceStatusEl = document.getElementById('face-status');
                const cameraWrapper = document.getElementById('camera-wrapper');
                const videoEl = document.getElementById('face-video');
                const btnRetryFace = document.getElementById('btn-retry-face');

                let stream = null;
                let scanInterval = null;
                let isScanning = false;
                let faceMatcher = null;
                let modelsLoaded = false;

                function stopCamera() {
                    if (scanInterval) {
                        clearInterval(scanInterval);
                        scanInterval = null;
                    }
                    isScanning = false;
                    if (stream) {
                        stream.getTracks().forEach(t => t.stop());
                        stream = null;
                    }
                }

                async function startFaceVerification() {
                    faceVerified = false;
                    faceConfidence = null;
                    syncButtonState();

                    btnRetryFace.classList.add('hidden');
                    cameraWrapper.classList.remove('hidden');
                    faceBoxEl.className = 'p-3.5 rounded-xl bg-gray-50 border border-gray-200 text-left text-xs space-y-2.5';

                    try {
                        if (!modelsLoaded) {
                            faceStatusEl.textContent = 'Cargando modelos de reconocimiento facial...';
                            await Promise.all([
                                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                            ]);
                            const labeled = new faceapi.LabeledFaceDescriptors(
                                employeeId,
                                [new Float32Array(employeeDescriptor)]
                            );
                            faceMatcher = new faceapi.FaceMatcher([labeled], 0.50);
                            modelsLoaded = true;
                        }

                        faceStatusEl.textContent = 'Activando cámara frontal...';
                        stream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'user' },
                            audio: false
                        });
                        videoEl.srcObject = stream;
                        faceStatusEl.textContent = 'Mira de frente a la cámara para verificar tu identidad...';

                        scanInterval = setInterval(async () => {
                            if (faceVerified || isScanning || videoEl.readyState !== 4) return;
                            isScanning = true;

                            try {
                                const detection = await faceapi
                                    .detectSingleFace(videoEl, new faceapi.TinyFaceDetectorOptions())
                                    .withFaceLandmarks()
                                    .withFaceDescriptor();

                                if (!detection) {
                                    faceStatusEl.textContent = 'Coloca tu rostro dentro del recuadro con buena luz...';
                                    return;
                                }

                                const match = faceMatcher.findBestMatch(detection.descriptor);
                                if (match.label === employeeId) {
                                    faceConfidence = Math.round((1 - match.distance) * 100);
                                    faceVerified = true;
                                    stopCamera();

                                    cameraWrapper.classList.add('hidden');
                                    faceBoxEl.className = 'p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-left text-xs space-y-1';
                                    faceStatusEl.textContent = `Rostro verificado correctamente (coincidencia ${faceConfidence}%).`;
                                    btnRetryFace.classList.remove('hidden');
                                    syncButtonState();
                                } else {
                                    faceStatusEl.textContent = 'El rostro no coincide con tu perfil. Intenta de nuevo con mejor iluminación.';
                                }
                            } finally {
                                isScanning = false;
                            }
                        }, 1200);
                    } catch (err) {
                        stopCamera();
                        faceBoxEl.className = 'p-3.5 rounded-xl bg-red-50 border border-red-200 text-left text-xs space-y-2';
                        faceStatusEl.textContent = 'No se pudo acceder a la cámara. Otorga permiso de cámara y toca "Reintentar".';
                        btnRetryFace.classList.remove('hidden');
                    }
                }

                btnRetryFace.addEventListener('click', startFaceVerification);
                window.addEventListener('beforeunload', stopCamera);
                startFaceVerification();
            }

            // 5. Enviar checada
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
                if (requiresGeofence && !currentCoords) {
                    showFeedback(false, 'Primero debemos obtener tu ubicación GPS.');
                    return;
                }
                if (hasFaceDescriptor && !faceVerified) {
                    showFeedback(false, 'Primero debemos verificar tu rostro con la cámara.');
                    return;
                }

                btnCheckIn.disabled = true;
                const originalText = btnCheckIn.textContent.trim();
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
                            latitude: currentCoords?.latitude ?? null,
                            longitude: currentCoords?.longitude ?? null,
                            accuracy_meters: currentCoords?.accuracy_meters ?? null,
                            notes: notesInput.value.trim() || null,
                            face_verified: faceVerified,
                            confidence: faceConfidence
                        })
                    });

                    const isJson = res.headers.get('content-type')?.includes('application/json');
                    const data = isJson ? await res.json() : null;

                    if (res.ok && data?.ok) {
                        showFeedback(true, `${data.message} (${data.time})`);
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        const msg = data?.message || (res.status === 419
                            ? 'Tu sesión expiró. Recarga la página e intenta de nuevo.'
                            : 'No se pudo registrar la checada.');
                        showFeedback(false, msg);
                        btnCheckIn.textContent = originalText;
                        syncButtonState();
                    }
                } catch (e) {
                    showFeedback(false, 'Error de conexión. Verifica tu internet e intenta de nuevo.');
                    btnCheckIn.textContent = originalText;
                    syncButtonState();
                }
            });
        });
    </script>
</x-app-layout>