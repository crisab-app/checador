<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Empleados</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Cupo utilizado: <strong>{{ $activeCount }} / {{ $company->max_employees }}</strong> empleados activos
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($activeCount < $company->max_employees)
                    <a href="{{ route('company.employees.import.form') }}"
                       class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg shadow-sm hover:bg-gray-50 transition">
                        Importar CSV
                    </a>
                    <a href="{{ route('company.employees.create') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition">
                        + Nuevo Empleado
                    </a>
                @else
                    <span class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-600 text-sm font-semibold rounded-lg cursor-not-allowed">
                        Límite de plan alcanzado ({{ $company->max_employees }})
                    </span>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left font-semibold text-gray-600">Empleado</th>
                                <th class="px-6 py-3 text-left font-semibold text-gray-600">Sucursal</th>
                                <th class="px-6 py-3 text-left font-semibold text-gray-600">Checado Remoto</th>
                                <th class="px-6 py-3 text-left font-semibold text-gray-600">Estatus</th>
                                <th class="px-6 py-3 text-right font-semibold text-gray-600">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($employees as $employee)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $employee->name }}</div>
                                        <div class="text-xs text-gray-500 flex flex-wrap gap-x-3 gap-y-0.5 mt-0.5">
                                            @if($employee->rfc)
                                                <span class="font-mono">RFC: {{ $employee->rfc }}</span>
                                            @endif
                                            @if($employee->pin)
                                                <span class="font-mono">PIN: {{ $employee->pin }}</span>
                                            @endif
                                            @if($employee->email)
                                                <span>{{ $employee->email }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-700">
                                        {{ $employee->branch?->name ?? 'Sin asignar' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($employee->allow_remote_checkin)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                                Permitido (Campo)
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">
                                                Solo Geocerca
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($employee->is_active)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Activo</span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Inactivo</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                                        <a href="{{ route('company.employees.edit', $employee) }}" class="text-indigo-600 hover:underline font-medium">
                                            Editar
                                        </a>
                                        <form method="POST" action="{{ route('company.employees.toggle-status', $employee) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-semibold {{ $employee->is_active ? 'text-amber-600 hover:text-amber-800' : 'text-emerald-600 hover:text-emerald-800' }}">
                                                {{ $employee->is_active ? 'Desactivar' : 'Reactivar' }}
                                            </button>
                                        </form>
                                        <form method="POST"
                                              action="{{ route('company.employees.destroy', $employee) }}"
                                              class="inline"
                                              onsubmit="return confirm('¿Eliminar permanentemente a {{ addslashes($employee->name) }}? Esta acción no se puede deshacer.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-gray-400 hover:text-red-700">
                                                Eliminar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                        Aún no tienes empleados registrados. Haz clic en <strong>+ Nuevo Empleado</strong> o en <strong>Importar CSV</strong> para comenzar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>