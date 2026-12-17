<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $company->name }}
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    ID: {{ $company->visual_id }} · Plan: <strong class="uppercase">{{ $company->billing_plan }}</strong> · Zona horaria: {{ $company->timezone }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('company.branches.index') }}"
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition">
                    Sucursales y GPS
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Tarjetas de resumen --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                    <p class="text-xs font-semibold text-gray-500 uppercase">Empleados Activos</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">
                        {{ $activeEmployeesCount }}
                        <span class="text-sm font-normal text-gray-500">/ {{ $company->max_employees }} permitidos</span>
                    </p>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                    <p class="text-xs font-semibold text-gray-500 uppercase">Sucursales (Geocercas)</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $branchesCount }}</p>
                    <a href="{{ route('company.branches.index') }}" class="inline-block text-xs font-semibold text-indigo-600 hover:underline mt-2">
                        Administrar sucursales →
                    </a>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                    <p class="text-xs font-semibold text-gray-500 uppercase">Facturación CFDI 4.0</p>
                    @if ($company->rfc && strtoupper((string) $company->capital_regime) === 'ACTIVO')
                        <p class="text-base font-semibold text-emerald-700 mt-2">✓ Datos fiscales activos</p>
                        <p class="text-xs text-gray-500 mt-0.5">RFC: {{ $company->rfc }}</p>
                    @else
                        <p class="text-base font-semibold text-amber-600 mt-2">Pendiente configurar CSF</p>
                    @endif
                    <a href="{{ route('profile.edit') }}#datos-fiscales" class="inline-block text-xs font-semibold text-indigo-600 hover:underline mt-2">
                        Configurar en Mi Perfil →
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>