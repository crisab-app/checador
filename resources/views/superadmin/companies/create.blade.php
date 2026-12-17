<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Registrar Nueva Empresa
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Crea el espacio de trabajo (tenant) y asigna a su administrador principal.
                </p>
            </div>
            <a href="{{ route('superadmin.companies.index') }}"
               class="text-sm text-gray-600 hover:text-gray-900 underline">
                ← Volver al listado
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('superadmin.companies.store') }}" class="space-y-6">
                @csrf

                {{-- Sección 1: Datos de la Empresa --}}
                <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="text-base font-semibold text-gray-800">1. Datos de la Empresa</h3>
                        <p class="text-xs text-gray-500">Configuración fiscal, zona horaria para checadas y límites del plan.</p>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <x-input-label for="company_name" value="Nombre de la Empresa *" />
                            <x-text-input id="company_name" name="company_name" type="text"
                                class="mt-1 block w-full" placeholder="Ej. Comercializadora del Caribe S.A."
                                :value="old('company_name')" required autofocus />
                            <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="phone" value="Teléfono de Contacto" />
                            <x-text-input id="phone" name="phone" type="text"
                                class="mt-1 block w-full" placeholder="Ej. 998 123 4567"
                                :value="old('phone')" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="country" value="País *" />
                            <x-text-input id="country" name="country" type="text"
                                class="mt-1 block w-full" :value="old('country', 'México')" required />
                            <x-input-error :messages="$errors->get('country')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="timezone" value="Zona Horaria *" />
                            <select id="timezone" name="timezone"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="America/Cancun" @selected(old('timezone', 'America/Cancun') === 'America/Cancun')>America/Cancun (Quintana Roo)</option>
                                <option value="America/Mexico_City" @selected(old('timezone') === 'America/Mexico_City')>America/Mexico_City (Centro)</option>
                                <option value="America/Monterrey" @selected(old('timezone') === 'America/Monterrey')>America/Monterrey (Norte)</option>
                                <option value="America/Tijuana" @selected(old('timezone') === 'America/Tijuana')>America/Tijuana (Pacífico)</option>
                                <option value="America/Merida" @selected(old('timezone') === 'America/Merida')>America/Merida (Sureste)</option>
                            </select>
                            <x-input-error :messages="$errors->get('timezone')" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="billing_plan" value="Plan *" />
                                <select id="billing_plan" name="billing_plan"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="trial" @selected(old('billing_plan') === 'trial')>Trial</option>
                                    <option value="basic" @selected(old('billing_plan') === 'basic')>Básico</option>
                                    <option value="pro" @selected(old('billing_plan') === 'pro')>Pro</option>
                                </select>
                            </div>

                            <div>
                                <x-input-label for="max_employees" value="Límite Emp. *" />
                                <x-text-input id="max_employees" name="max_employees" type="number" min="1"
                                    class="mt-1 block w-full" :value="old('max_employees', 10)" required />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Sección 2: Administrador de la Empresa --}}
                <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="text-base font-semibold text-gray-800">2. Administrador de la Empresa</h3>
                        <p class="text-xs text-gray-500">Usuario dueño de la cuenta con permisos para crear sucursales y empleados.</p>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <x-input-label for="admin_name" value="Nombre Completo *" />
                            <x-text-input id="admin_name" name="admin_name" type="text"
                                class="mt-1 block w-full" placeholder="Ej. Juan Pérez"
                                :value="old('admin_name')" required />
                            <x-input-error :messages="$errors->get('admin_name')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="admin_email" value="Correo Electrónico *" />
                            <x-text-input id="admin_email" name="admin_email" type="email"
                                class="mt-1 block w-full" placeholder="admin@empresa.com"
                                :value="old('admin_email')" required />
                            <x-input-error :messages="$errors->get('admin_email')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="admin_password" value="Contraseña Inicial *" />
                            <x-text-input id="admin_password" name="admin_password" type="password"
                                class="mt-1 block w-full" placeholder="Mínimo 8 caracteres" required />
                            <x-input-error :messages="$errors->get('admin_password')" class="mt-1" />
                        </div>
                    </div>
                </div>

                {{-- Acciones --}}
                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('superadmin.companies.index') }}"
                       class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md text-sm font-medium hover:bg-gray-50">
                        Cancelar
                    </a>
                    <x-primary-button>
                        Crear Empresa
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>