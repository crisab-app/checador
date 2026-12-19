<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold text-gray-900">Acceso para Empleados</h1>
        <p class="text-xs text-gray-500 mt-1">
            Ingresa el código de tu empresa, tu RFC y tu PIN personal.
        </p>
    </div>

    <form method="POST" action="{{ route('employee.login.store') }}" class="space-y-4">
        @csrf

        {{-- Código de Empresa --}}
        <div>
            <x-input-label for="company_code" value="Código de Empresa" />
            <x-text-input
                id="company_code"
                name="company_code"
                type="text"
                class="mt-1 block w-full uppercase tracking-wider font-semibold"
                :value="old('company_code')"
                placeholder="Ej. CRISAB01"
                required
                autofocus
                autocomplete="organization"
                oninput="this.value = this.value.toUpperCase().trim()"
            />
            <x-input-error :messages="$errors->get('company_code')" class="mt-2" />
        </div>

        {{-- RFC --}}
        <div>
            <x-input-label for="rfc" value="RFC" />
            <x-text-input
                id="rfc"
                name="rfc"
                type="text"
                maxlength="13"
                class="mt-1 block w-full uppercase tracking-wider font-mono"
                :value="old('rfc')"
                placeholder="Ej. TOLE760101ABC"
                required
                oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
            />
            <x-input-error :messages="$errors->get('rfc')" class="mt-2" />
        </div>

        {{-- PIN --}}
        <div>
            <x-input-label for="pin" value="PIN de acceso" />
            <x-text-input
                id="pin"
                name="pin"
                type="password"
                inputmode="numeric"
                maxlength="10"
                class="mt-1 block w-full tracking-widest text-center text-lg font-bold"
                placeholder="••••"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('pin')" class="mt-2" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full justify-center py-3 text-sm">
                Entrar a Checar
            </x-primary-button>
        </div>

        <div class="text-center pt-3 border-t border-gray-100">
            <a href="{{ route('login') }}" class="text-xs text-indigo-600 hover:underline font-medium">
                ¿Eres administrador de empresa? Inicia sesión aquí
            </a>
        </div>
    </form>
</x-guest-layout>