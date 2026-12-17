<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checador | Control de Asistencia con GPS y Biometría</title>
    <meta name="description" content="Controla las entradas y salidas de tu personal con geocerca GPS, múltiples sucursales y reportes en tiempo real.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-gray-800 antialiased selection:bg-indigo-600 selection:text-white">

    {{-- Navegación --}}
    <header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                    </svg>
                </div>
                <span class="text-lg font-bold tracking-tight text-gray-900">
                    Checador<span class="text-indigo-600">.app</span>
                </span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-gray-600">
                <a href="#funciones" class="hover:text-indigo-600 transition">Funciones</a>
                <a href="#como-funciona" class="hover:text-indigo-600 transition">Cómo funciona</a>
                <a href="#planes" class="hover:text-indigo-600 transition">Planes</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition shadow-sm">
                        Ir al Panel
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="text-sm font-medium text-gray-700 hover:text-indigo-600 px-3 py-2 transition">
                        Iniciar sesión
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition shadow-sm">
                            Prueba gratis
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-indigo-50/70 via-white to-white pt-16 pb-20 lg:pt-24 lg:pb-28">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-7 space-y-6">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-100 text-indigo-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Sin equipos costosos · Funciona en cualquier celular
                </span>

                <h1 class="text-4xl sm:text-5xl font-extrabold text-gray-900 tracking-tight leading-tight">
                    Control de asistencia exacto con <span class="text-indigo-600">geocerca GPS</span> en tiempo real.
                </h1>

                <p class="text-lg text-gray-600 max-w-2xl leading-relaxed">
                    Asegura que tu equipo registre sus entradas y salidas únicamente dentro de tu empresa o sucursal. Administra empleados presenciales y en campo desde un solo panel.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('register') }}"
                       class="px-6 py-3.5 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-700 transition shadow-md shadow-indigo-200">
                        Registrar mi empresa gratis
                    </a>
                    <a href="#como-funciona"
                       class="px-6 py-3.5 bg-white text-gray-700 font-semibold rounded-xl border border-gray-200 hover:bg-gray-50 transition">
                        Ver cómo funciona
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-6 pt-4 text-xs text-gray-500">
                    <span class="flex items-center gap-1.5">✓ Plan Trial hasta 10 empleados</span>
                    <span class="flex items-center gap-1.5">✓ Configuración en 2 minutos</span>
                    <span class="flex items-center gap-1.5">✓ Facturación CFDI 4.0</span>
                </div>
            </div>

            {{-- Tarjeta visual de simulación de checada --}}
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl shadow-xl border border-gray-200 p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                        <div>
                            <p class="text-xs text-gray-400 uppercase font-semibold">Registro de Entrada</p>
                            <p class="text-base font-bold text-gray-900">Sucursal Matriz Cancún</p>
                        </div>
                        <span class="px-2.5 py-1 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full">
                            En geocerca
                        </span>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Empleado</span>
                            <span class="font-semibold text-gray-900">Carlos Mendoza (#014)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Hora registrada</span>
                            <span class="font-mono font-semibold text-gray-900">08:58:12 AM</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Distancia al punto</span>
                            <span class="font-semibold text-emerald-700">12 metros (Radio: 100 m)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Validación</span>
                            <span class="font-semibold text-indigo-700">GPS + Dispositivo verificado</span>
                        </div>
                    </div>

                    <div class="w-full py-3 rounded-xl bg-emerald-600 text-white text-center text-sm font-semibold">
                        ✓ Asistencia registrada correctamente
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Funciones principales --}}
    <section id="funciones" class="py-20 bg-white border-t border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <h2 class="text-3xl font-bold text-gray-900">Candados reales para el control de tu personal</h2>
                <p class="text-gray-600 mt-3">Diseñado para eliminar checadas falsas, olvidos y hojas de cálculo manuales.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="p-6 rounded-2xl border border-gray-200 hover:border-indigo-200 hover:shadow-md transition">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold mb-4">GPS</div>
                    <h3 class="text-lg font-semibold text-gray-900">Geocerca por Sucursal</h3>
                    <p class="text-sm text-gray-600 mt-2 leading-relaxed">
                        Define las coordenadas exactas y el radio permitido en metros para cada oficina, tienda o bodega.
                    </p>
                </div>

                <div class="p-6 rounded-2xl border border-gray-200 hover:border-indigo-200 hover:shadow-md transition">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold mb-4">CAM</div>
                    <h3 class="text-lg font-semibold text-gray-900">Personal en Campo</h3>
                    <p class="text-sm text-gray-600 mt-2 leading-relaxed">
                        Autoriza checado remoto solo a técnicos, vendedores o choferes específicos guardando su ubicación exacta.
                    </p>
                </div>

                <div class="p-6 rounded-2xl border border-gray-200 hover:border-indigo-200 hover:shadow-md transition">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold mb-4">SAT</div>
                    <h3 class="text-lg font-semibold text-gray-900">Facturación Automatizada</h3>
                    <p class="text-sm text-gray-600 mt-2 leading-relaxed">
                        Sube tu Constancia de Situación Fiscal en PDF y el sistema extrae tus datos para facturación mensual CFDI 4.0.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Cómo funciona --}}
    <section id="como-funciona" class="py-20 bg-gray-50 border-t border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <h2 class="text-3xl font-bold text-gray-900">Empieza en 3 pasos</h2>
                <p class="text-gray-600 mt-3">Sin instalaciones complicadas ni lectores de huella que se descomponen.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-6 rounded-2xl border border-gray-200">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Paso 1</span>
                    <h3 class="text-lg font-semibold text-gray-900 mt-2">Crea tu empresa</h3>
                    <p class="text-sm text-gray-600 mt-2">Regístrate en menos de un minuto con tu zona horaria y activa tu plan Trial gratuito.</p>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Paso 2</span>
                    <h3 class="text-lg font-semibold text-gray-900 mt-2">Configura tus sucursales</h3>
                    <p class="text-sm text-gray-600 mt-2">Captura la ubicación GPS de cada sucursal con un clic y define el radio permitido.</p>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Paso 3</span>
                    <h3 class="text-lg font-semibold text-gray-900 mt-2">Da de alta a tu equipo</h3>
                    <p class="text-sm text-gray-600 mt-2">Tus empleados checan desde su navegador móvil y tú consultas la asistencia al instante.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Planes --}}
    <section id="planes" class="py-20 bg-white border-t border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <h2 class="text-3xl font-bold text-gray-900">Planes claros que crecen contigo</h2>
                <p class="text-gray-600 mt-3">Prueba gratis durante 1 mes sin compromisos y escala según tu equipo.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                {{-- Plan Inicial (1 mes gratis -> $50 + IVA) --}}
                <div class="p-8 rounded-2xl border border-gray-200 flex flex-col justify-between">
                    <div>
                        <span class="inline-block px-2.5 py-1 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full mb-3">
                            1er mes gratis
                        </span>
                        <h3 class="text-lg font-bold text-gray-900">Inicial</h3>
                        <p class="text-sm text-gray-500 mt-1">Ideal para negocios pequeños</p>
                        <p class="text-4xl font-extrabold text-gray-900 mt-5">
                            $50 <span class="text-sm font-normal text-gray-500">MXN + IVA / mes</span>
                        </p>
                        <p class="text-xs text-gray-400 mt-1">Después de tu mes de prueba gratis</p>
                        <ul class="mt-6 space-y-3 text-sm text-gray-600">
                            <li>✓ Hasta 10 empleados</li>
                            <li>✓ 1 sucursal con geocerca GPS</li>
                            <li>✓ Panel de administración</li>
                            <li>✓ Factura CFDI 4.0 mensual</li>
                        </ul>
                    </div>
                    <a href="{{ route('register') }}" class="mt-8 block w-full py-2.5 text-center rounded-lg border border-indigo-600 text-indigo-600 font-semibold text-sm hover:bg-indigo-50 transition">
                        Empezar mes gratis
                    </a>
                </div>

                {{-- Plan PyME ($150 + IVA) --}}
                <div class="p-8 rounded-2xl border-2 border-indigo-600 shadow-lg relative flex flex-col justify-between">
                    <span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-indigo-600 text-white text-xs font-semibold px-3 py-1 rounded-full">
                        Más popular
                    </span>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mt-2">PyME</h3>
                        <p class="text-sm text-gray-500 mt-1">Para empresas en crecimiento</p>
                        <p class="text-4xl font-extrabold text-gray-900 mt-5">
                            $150 <span class="text-sm font-normal text-gray-500">MXN + IVA / mes</span>
                        </p>
                        <p class="text-xs text-gray-400 mt-1">Control multi-sucursal y campo</p>
                        <ul class="mt-6 space-y-3 text-sm text-gray-600">
                            <li>✓ Hasta 35 empleados</li>
                            <li>✓ Sucursales ilimitadas</li>
                            <li>✓ Permisos de checado en campo</li>
                            <li>✓ Reportes de asistencia y retardos</li>
                            <li>✓ Factura CFDI 4.0 mensual</li>
                        </ul>
                    </div>
                    <a href="{{ route('register') }}" class="mt-8 block w-full py-2.5 text-center rounded-lg bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-700 transition">
                        Elegir plan PyME
                    </a>
                </div>

                {{-- Plan Empresarial (A cotización) --}}
                <div class="p-8 rounded-2xl border border-gray-200 flex flex-col justify-between bg-gray-50/50">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 mt-2">Empresarial</h3>
                        <p class="text-sm text-gray-500 mt-1">A la medida de tu operación</p>
                        <p class="text-3xl font-extrabold text-gray-900 mt-6">
                            A cotización
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Según la cantidad de empleados</p>
                        <ul class="mt-6 space-y-3 text-sm text-gray-600">
                            <li>✓ Más de 35 empleados</li>
                            <li>✓ Sucursales y geocercas ilimitadas</li>
                            <li>✓ Roles y permisos personalizados</li>
                            <li>✓ Soporte prioritario directo</li>
                            <li>✓ Factura CFDI 4.0 mensual</li>
                        </ul>
                    </div>
                    <a href="mailto:ventas@administrarme.com?subject=Cotizaci%C3%B3n%20Plan%20Empresarial%20Checador"
                       class="mt-8 block w-full py-2.5 text-center rounded-lg border border-gray-300 bg-white text-gray-800 font-semibold text-sm hover:bg-gray-100 transition">
                        Solicitar cotización
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="bg-gray-900 text-gray-400 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm">
            <p>© {{ date('Y') }} Administrarme · Todos los derechos reservados.</p>
            <div class="flex gap-6">
                <a href="{{ route('login') }}" class="hover:text-white transition">Acceso clientes</a>
                <a href="{{ route('register') }}" class="hover:text-white transition">Crear cuenta</a>
            </div>
        </div>
    </footer>

</body>
</html>