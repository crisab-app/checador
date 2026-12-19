<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar Empleado: {{ $employee->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <form method="POST" action="{{ route('company.employees.update', $employee) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <x-input-label for="name" value="Nombre completo *" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $employee->name)" required />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="employee_number" value="No. Empleado" />
                            <x-text-input id="employee_number" name="employee_number" type="text" class="mt-1 block w-full" :value="old('employee_number', $employee->employee_number)" />
                            <x-input-error :messages="$errors->get('employee_number')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="position" value="Puesto" />
                            <x-text-input id="position" name="position" type="text" class="mt-1 block w-full" :value="old('position', $employee->position)" />
                            <x-input-error :messages="$errors->get('position')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="rfc" value="RFC (acceso móvil)" />
                            <x-text-input
                                id="rfc"
                                name="rfc"
                                type="text"
                                maxlength="13"
                                class="mt-1 block w-full uppercase font-mono"
                                :value="old('rfc', $employee->rfc)"
                                placeholder="Ej. TOLE760101ABC"
                                oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                            />
                            <x-input-error :messages="$errors->get('rfc')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="pin" value="PIN (4 dígitos)" />
                            <x-text-input id="pin" name="pin" type="text" inputmode="numeric" maxlength="10" class="mt-1 block w-full" :value="old('pin', $employee->pin)" />
                            <x-input-error :messages="$errors->get('pin')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="branch_id" value="Sucursal asignada" />
                        <select id="branch_id" name="branch_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">-- Sin sucursal fija --</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $employee->branch_id) == $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                    </div>

                    @include('company.employees._face-capture', ['hasFace' => !empty($employee->face_descriptor)])

                    <div class="border-t pt-4 space-y-4">
                        <p class="text-xs text-gray-500 font-medium">Acceso opcional con correo (déjalo vacío si usa RFC + PIN o solo Kiosco)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="email" value="Correo electrónico (opcional)" />
                                <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $employee->email)" />
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="password" value="Nueva contraseña (opcional)" />
                                <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" placeholder="Vacío para conservar la actual" />
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="allow_remote_checkin" value="1" @checked(old('allow_remote_checkin', $employee->allow_remote_checkin))
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span class="text-sm text-gray-700 font-medium">Permitir checado remoto (fuera de geocerca / personal en campo)</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4">
                        <a href="{{ route('company.employees.index') }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                        <x-primary-button>Actualizar Empleado</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>