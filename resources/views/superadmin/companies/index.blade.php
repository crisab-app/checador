<x-app-layout>
    @php
        $duplicateRfcs = $duplicateRfcs ?? collect();
    @endphp

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Panel Superadmin — Empresas
            </h2>
            <a href="{{ route('superadmin.companies.create') }}"
               class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                + Nueva Empresa
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 rounded-md">
                    {{ session('status') }}
                </div>
            @endif

            @if ($duplicateRfcs->isNotEmpty())
                <div class="mb-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                    <p class="text-sm font-semibold">
                        Alerta: {{ $duplicateRfcs->count() === 1 ? '1 RFC está registrado' : $duplicateRfcs->count() . ' RFC están registrados' }} en más de una cuenta.
                    </p>
                    <p class="text-xs text-amber-800 mt-1">
                        Revisa si se trata de un alta duplicada por error o de una misma empresa operando varias cuentas (por ejemplo, distintos registros patronales IMSS).
                    </p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($duplicateRfcs as $rfc => $total)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-mono font-semibold rounded-lg bg-white border border-amber-300 text-amber-900">
                                {{ $rfc }}
                                <span class="font-sans font-normal text-amber-700">({{ $total }} cuentas)</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 uppercase text-xs">
                                <th class="py-2 px-2">ID Visual</th>
                                <th class="py-2 px-2">Empresa</th>
                                <th class="py-2 px-2">Plan / Límite</th>
                                <th class="py-2 px-2">Usuarios / Sucursales</th>
                                <th class="py-2 px-2">Estado</th>
                                <th class="py-2 px-2 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($companies as $company)
                                @php
                                    $normalizedRfc = $company->rfc
                                        ? preg_replace('/[^A-Z0-9Ñ&]/u', '', mb_strtoupper(trim((string) $company->rfc), 'UTF-8'))
                                        : null;
                                    $rfcCount = $normalizedRfc ? $duplicateRfcs->get($normalizedRfc, 0) : 0;
                                @endphp
                                <tr class="{{ $rfcCount > 1 ? 'bg-amber-50/40' : '' }}">
                                    <td class="py-3 px-2 font-mono text-xs whitespace-nowrap">{{ $company->visual_id }}</td>
                                    <td class="py-3 px-2 font-medium text-gray-900">
                                        <div>{{ $company->name }}</div>
                                        <div class="text-xs text-gray-500 font-normal">{{ $company->timezone }}</div>
                                        @if ($company->rfc)
                                            <div class="text-xs font-mono text-gray-600 font-normal mt-0.5">
                                                RFC: {{ $company->rfc }}
                                            </div>
                                        @endif
                                        @if ($rfcCount > 1)
                                            <span class="mt-1 inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-full bg-amber-100 text-amber-800 border border-amber-200">
                                                RFC duplicado ({{ $rfcCount }} cuentas)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-2 whitespace-nowrap">
                                        <span class="uppercase font-semibold">{{ $company->billing_plan }}</span>
                                        <span class="text-gray-500">({{ $company->max_employees }} emp.)</span>
                                    </td>
                                    <td class="py-3 px-2 whitespace-nowrap">{{ $company->users_count }} / {{ $company->branches_count }}</td>
                                    <td class="py-3 px-2 whitespace-nowrap">
                                        @if ($company->is_active)
                                            <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Activa</span>
                                        @else
                                            <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Suspendida</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-2 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('superadmin.companies.edit', $company) }}"
                                               class="px-3 py-1 text-xs rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-medium">
                                                Editar
                                            </a>

                                            <form method="POST" action="{{ route('superadmin.companies.toggle', $company) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="px-3 py-1 text-xs rounded-md {{ $company->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                                                    {{ $company->is_active ? 'Suspender' : 'Activar' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-gray-500">
                                        Aún no hay empresas registradas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $companies->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>