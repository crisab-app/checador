<x-app-layout>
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 uppercase text-xs">
                            <th class="py-2">ID Visual</th>
                            <th class="py-2">Empresa</th>
                            <th class="py-2">Plan / Límite</th>
                            <th class="py-2">Usuarios / Sucursales</th>
                            <th class="py-2">Estado</th>
                            <th class="py-2 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($companies as $company)
                            <tr>
                                <td class="py-3 font-mono text-xs">{{ $company->visual_id }}</td>
                                <td class="py-3 font-medium text-gray-900">
                                    {{ $company->name }}
                                    <div class="text-xs text-gray-500">{{ $company->timezone }}</div>
                                </td>
                                <td class="py-3">
                                    <span class="uppercase font-semibold">{{ $company->billing_plan }}</span>
                                    <span class="text-gray-500">({{ $company->max_employees }} emp.)</span>
                                </td>
                                <td class="py-3">{{ $company->users_count }} / {{ $company->branches_count }}</td>
                                <td class="py-3">
                                    @if ($company->is_active)
                                        <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Activa</span>
                                    @else
                                        <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Suspendida</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <form method="POST" action="{{ route('superadmin.companies.toggle', $company) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="px-3 py-1 text-xs rounded-md {{ $company->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                                            {{ $company->is_active ? 'Suspender' : 'Activar' }}
                                        </button>
                                    </form>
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

                <div class="mt-4">{{ $companies->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>