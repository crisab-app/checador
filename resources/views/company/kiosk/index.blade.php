<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Modo Kiosco - {{ $company->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-white min-h-screen flex flex-col">

    {{-- Barra superior --}}
    <header class="px-6 py-4 bg-slate-900 border-b border-slate-800 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-bold tracking-tight">{{ $company->name }}</h1>
            <p class="text-xs text-slate-400">Modo Kiosco · Reconocimiento Facial</p>
        </div>

        <div class="flex items-center gap-3">
            <select id="branch-select" class="bg-slate-800 border-slate-700 text-sm rounded-lg text-white">
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($selectedBranchId == $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>

            <a href="{{ route('company.dashboard') }}" class="px-3 py-2 text-xs font-semibold bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-300">
                Salir del Kiosco
            </a>
        </div>
    </header>

    {{-- Contenido principal --}}
    <main class="flex-1 flex flex-col items-center justify-center p-6 gap-6">

        {{-- Reloj en vivo --}}
        <div class="text-center">
            <div id="live-clock" class="text-5xl sm:text-6xl font-extrabold tracking-tight tabular-nums">--:--:--</div>
            <div id="live-date" class="text-sm text-slate-400 mt-1 capitalize"></div>
        </div>

        {{-- Cámara --}}
        <div class="relative w-full max-w-lg rounded-2xl overflow-hidden bg-black border-2 border-slate-800 shadow-2xl">
            <video id="kiosk-video" autoplay muted playsinline class="w-full h-auto"></video>

            {{-- Overlay de resultado --}}
            <div id="result-overlay" class="hidden absolute inset-0 flex flex-col items-center justify-center p-6 text-center backdrop-blur-sm">
                <div id="result-badge" class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3"></div>
                <div id="result-name" class="text-3xl font-extrabold"></div>
                <div id="result-time" class="text-lg font-medium mt-1 opacity-90"></div>
            </div>
        </div>

        <p id="kiosk-status" class="text-sm text-indigo-300 font-medium text-center">
            Cargando modelos de reconocimiento facial...
        </p>

        {{-- Respaldo por PIN --}}
        <div class="w-full max-w-sm bg-slate-900 border border-slate-800 rounded-xl p-4">
            <p class="text-xs text-slate-400 mb-2 text-center">¿Problemas con la cámara? Registra con tu PIN:</p>
            <form id="pin-form" class="flex gap-2">
                <input type="password" id="pin-input" inputmode="numeric" maxlength="10" placeholder="Ingresa tu PIN"
                    class="flex-1 bg-slate-800 border-slate-700 text-white rounded-lg text-center tracking-widest font-bold">
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 rounded-lg text-sm font-semibold">
                    Checar
                </button>
            </form>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js"></script>
    <script>
        const EMPLOYEES = @json($employees);
        const CHECKIN_URL = "{{ route('company.kiosk.checkin') }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';

        const video = document.getElementById('kiosk-video');
        const statusEl = document.getElementById('kiosk-status');
        const overlay = document.getElementById('result-overlay');
        const badgeEl = document.getElementById('result-badge');
        const nameEl = document.getElementById('result-name');
        const timeEl = document.getElementById('result-time');
        const branchSelect = document.getElementById('branch-select');

        let isProcessing = false;
        let faceMatcher = null;

        // Reloj en vivo
        function updateClock() {
            const now = new Date();
            document.getElementById('live-clock').textContent = now.toLocaleTimeString('es-MX', { hour12: false });
            document.getElementById('live-date').textContent = now.toLocaleDateString('es-MX', {
                weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
            });
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Sonido de confirmación sin archivos externos
        function playBeep(success = true) {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(success ? 880 : 300, ctx.currentTime);
            osc.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (success ? 0.15 : 0.3));
        }

        function showResult(ok, title, subtitle, type = 'in') {
            overlay.classList.remove('hidden', 'bg-emerald-900/90', 'bg-blue-900/90', 'bg-red-900/90');
            if (!ok) {
                overlay.classList.add('bg-red-900/90');
                badgeEl.textContent = 'Aviso';
                badgeEl.className = 'text-xs font-bold uppercase px-3 py-1 rounded-full mb-3 bg-red-500 text-white';
            } else if (type === 'in') {
                overlay.classList.add('bg-emerald-900/90');
                badgeEl.textContent = 'Entrada Registrada';
                badgeEl.className = 'text-xs font-bold uppercase px-3 py-1 rounded-full mb-3 bg-emerald-500 text-white';
            } else {
                overlay.classList.add('bg-blue-900/90');
                badgeEl.textContent = 'Salida Registrada';
                badgeEl.className = 'text-xs font-bold uppercase px-3 py-1 rounded-full mb-3 bg-blue-500 text-white';
            }

            nameEl.textContent = title;
            timeEl.textContent = subtitle;
            playBeep(ok);

            setTimeout(() => {
                overlay.classList.add('hidden');
                isProcessing = false;
            }, 3500);
        }

        async function sendCheckIn(payload) {
            isProcessing = true;
            try {
                const res = await fetch(CHECKIN_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        ...payload,
                        branch_id: branchSelect?.value || null,
                    }),
                });
                const data = await res.json();
                if (data.ok) {
                    showResult(true, data.employee_name, data.time, data.type);
                } else {
                    showResult(false, data.message || 'No se pudo registrar', '');
                }
            } catch (e) {
                showResult(false, 'Error de conexión', 'Intenta nuevamente');
            }
        }

        async function initKiosk() {
            try {
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                    faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                    faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                ]);

                const labeledDescriptors = EMPLOYEES
                    .filter(e => Array.isArray(e.face_descriptor) && e.face_descriptor.length === 128)
                    .map(e => new faceapi.LabeledFaceDescriptors(
                        String(e.id),
                        [new Float32Array(e.face_descriptor)]
                    ));

                if (labeledDescriptors.length > 0) {
                    faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.50);
                }

                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                video.srcObject = stream;

                statusEl.textContent = labeledDescriptors.length > 0
                    ? `Kiosco listo (${labeledDescriptors.length} rostros activos). Mira a la cámara para registrar.`
                    : 'No hay empleados con rostro registrado aún. Puedes usar el registro por PIN.';

                setInterval(async () => {
                    if (isProcessing || !faceMatcher || video.readyState !== 4) return;

                    const detection = await faceapi
                        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                        .withFaceLandmarks()
                        .withFaceDescriptor();

                    if (!detection) return;

                    const match = faceMatcher.findBestMatch(detection.descriptor);
                    if (match.label !== 'unknown') {
                        const confidence = Math.round((1 - match.distance) * 100);
                        await sendCheckIn({
                            method: 'kiosk_face',
                            user_id: parseInt(match.label, 10),
                            confidence: confidence,
                        });
                    }
                }, 1500);
            } catch (err) {
                statusEl.textContent = 'No se pudo iniciar la cámara: ' + err.message;
            }
        }

        document.getElementById('pin-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const pinInput = document.getElementById('pin-input');
            const pin = pinInput.value.trim();
            if (!pin || isProcessing) return;
            pinInput.value = '';
            await sendCheckIn({ method: 'kiosk_pin', pin });
        });

        initKiosk();
    </script>
</body>
</html>