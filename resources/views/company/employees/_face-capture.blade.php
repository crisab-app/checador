<div class="p-4 rounded-xl border border-indigo-100 bg-indigo-50/40 space-y-3">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-semibold text-gray-800">Biometría Facial (Modo Kiosco)</h3>
            <p class="text-xs text-gray-500">Captura el rostro para que el empleado pueda checar en la tablet.</p>
        </div>
        <span id="face-status-badge" class="px-2.5 py-1 text-xs font-semibold rounded-full {{ ($hasFace ?? false) ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' }}">
            {{ ($hasFace ?? false) ? 'Rostro registrado' : 'Sin registrar' }}
        </span>
    </div>

    <input type="hidden" name="face_descriptor" id="face_descriptor_input">

    <div id="camera-container" class="hidden space-y-2">
        <div class="relative w-full max-w-sm mx-auto overflow-hidden rounded-lg bg-black">
            <video id="face-video" autoplay muted playsinline class="w-full h-auto"></video>
        </div>
        <p id="face-feedback" class="text-xs text-center font-medium text-indigo-700">Cargando modelos de reconocimiento...</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" id="btn-start-camera"
            class="px-3 py-2 text-xs font-semibold bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
            {{ ($hasFace ?? false) ? 'Actualizar Rostro' : 'Abrir Cámara y Capturar Rostro' }}
        </button>

        <button type="button" id="btn-capture-face" disabled
            class="hidden px-3 py-2 text-xs font-semibold bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 disabled:opacity-50 transition">
            Capturar Ahora
        </button>

        <button type="button" id="btn-stop-camera"
            class="hidden px-3 py-2 text-xs font-semibold bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
            Cerrar Cámara
        </button>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
        const btnStart = document.getElementById('btn-start-camera');
        const btnCapture = document.getElementById('btn-capture-face');
        const btnStop = document.getElementById('btn-stop-camera');
        const container = document.getElementById('camera-container');
        const video = document.getElementById('face-video');
        const feedback = document.getElementById('face-feedback');
        const badge = document.getElementById('face-status-badge');
        const input = document.getElementById('face_descriptor_input');

        let stream = null;
        let modelsLoaded = false;

        async function loadModels() {
            if (modelsLoaded) return;
            feedback.textContent = 'Cargando modelos de IA (solo la primera vez)...';
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
            ]);
            modelsLoaded = true;
        }

        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach(t => t.stop());
                stream = null;
            }
            container.classList.add('hidden');
            btnCapture.classList.add('hidden');
            btnStop.classList.add('hidden');
            btnStart.classList.remove('hidden');
        }

        btnStart.addEventListener('click', async () => {
            container.classList.remove('hidden');
            btnStart.classList.add('hidden');
            btnStop.classList.remove('hidden');

            try {
                await loadModels();
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                video.srcObject = stream;
                btnCapture.classList.remove('hidden');
                btnCapture.disabled = false;
                feedback.textContent = 'Mira de frente a la cámara con buena luz y presiona "Capturar Ahora".';
            } catch (err) {
                feedback.textContent = 'Error al acceder a la cámara: ' + err.message;
            }
        });

        btnCapture.addEventListener('click', async () => {
            btnCapture.disabled = true;
            feedback.textContent = 'Analizando rostro...';

            const detection = await faceapi
                .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptor();

            if (!detection) {
                feedback.textContent = 'No se detectó un rostro claro. Acércate un poco y vuelve a intentar.';
                btnCapture.disabled = false;
                return;
            }

            input.value = JSON.stringify(Array.from(detection.descriptor));
            badge.textContent = 'Rostro listo para guardar';
            badge.className = 'px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800';
            feedback.textContent = '¡Rostro capturado con éxito! Ahora guarda el formulario.';
            stopCamera();
        });

        btnStop.addEventListener('click', stopCamera);
    });
</script>