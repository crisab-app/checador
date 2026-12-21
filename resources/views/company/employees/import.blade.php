<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Importar Empleados desde CSV
            </h2>
            <a href="{{ route('company.employees.index') }}" class="text-sm text-indigo-600 hover:underline">
                &larr; Volver a Empleados
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('import_skipped') && count(session('import_skipped')) > 0)
                <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
                    <p class="font-semibold mb-2">Filas omitidas ({{ count(session('import_skipped')) }}):</p>
                    <ul class="list-disc pl-5 space-y-1 text-xs">
                        @foreach (session('import_skipped') as $msg)
                            <li>{{ $msg }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Paso 1: Descargar Layout --}}
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h3 class="font-semibold text-gray-900">1. Descarga el layout oficial</h3>
                        <p class="text-xs text-gray-500 mt-1">
                            Ábrelo en Excel, llena tus empleados y guárdalo como <strong>CSV (delimitado por comas)</strong>.
                        </p>
                    </div>
                    <a href="{{ route('company.employees.template') }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">
                        Descargar Layout CSV
                    </a>
                </div>

                <div class="text-xs text-gray-600 bg-gray-50 p-3 rounded-lg border border-gray-100 space-y-1">
                    <p><strong>Cupo disponible en tu plan:</strong> {{ $remainingSlots }} empleado(s) ({{ $activeCount }} / {{ $company->max_employees }} activos).</p>
                    <p><strong>Columnas:</strong> <code class="font-mono">nombre</code> (obligatorio), <code class="font-mono">no_empleado</code>, <code class="font-mono">puesto</code>, <code class="font-mono">rfc</code>, <code class="font-mono">pin</code> (si lo dejas vacío se genera uno automático de 4 dígitos), <code class="font-mono">sucursal</code> (nombre exacto), <code class="font-mono">checado_remoto</code> (SI / NO), <code class="font-mono">correo</code>.</p>
                </div>
            </div>

            {{-- Paso 2: Subir CSV --}}
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <h3 class="font-semibold text-gray-900 mb-4">2. Sube tu archivo CSV</h3>

                <form method="POST" action="{{ route('company.employees.import') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="csv_file" value="Archivo CSV *" />
                        <input
                            id="csv_file"
                            name="csv_file"
                            type="file"
                            accept=".csv,text/csv"
                            required
                            class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                        />
                        <x-input-error :messages="$errors->get('csv_file')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('company.employees.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                        <x-primary-button>Importar Empleados</x-primary-button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>