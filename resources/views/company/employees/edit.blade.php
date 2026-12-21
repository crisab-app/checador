<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Expediente: {{ $employee->name }}
            </h2>
            <a href="{{ route('company.employees.index') }}" class="text-sm text-indigo-600 hover:underline">
                &larr; Volver a Empleados
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <form method="POST" action="{{ route('company.employees.update', $employee) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    @include('company.employees._form-fields', ['employee' => $employee])

                    <div class="flex items-center justify-end gap-3 pt-4 border-t">
                        <a href="{{ route('company.employees.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                        <x-primary-button>Actualizar Expediente</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>