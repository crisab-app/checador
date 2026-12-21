@php
    $isEdit = isset($employee) && $employee !== null;
@endphp

{{-- 1. DATOS GENERALES Y OPERATIVOS --}}
<div class="space-y-4">
    <h3 class="text-sm font-bold text-indigo-700 uppercase tracking-wider border-b pb-1">
        1. Datos Generales y Acceso
    </h3>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2">
            <x-input-label for="name" value="Nombre completo *" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $employee?->name)" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="employee_number" value="No. Empleado" />
            <x-text-input id="employee_number" name="employee_number" type="text" class="mt-1 block w-full" :value="old('employee_number', $employee?->employee_number)" placeholder="Ej. 014" />
            <x-input-error :messages="$errors->get('employee_number')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="position" value="Puesto" />
            <x-text-input id="position" name="position" type="text" class="mt-1 block w-full" :value="old('position', $employee?->position)" placeholder="Ej. Ventas / Almacén" />
            <x-input-error :messages="$errors->get('position')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="department" value="Departamento" />
            <x-text-input id="department" name="department" type="text" class="mt-1 block w-full" :value="old('department', $employee?->department)" placeholder="Ej. Administración" />
            <x-input-error :messages="$errors->get('department')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="pin" value="PIN de acceso (4 dígitos)" />
            <x-text-input id="pin" name="pin" type="text" inputmode="numeric" maxlength="10" class="mt-1 block w-full font-mono" :value="old('pin', $employee?->pin)" placeholder="Ej. 4821" />
            <x-input-error :messages="$errors->get('pin')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
        <div>
            <x-input-label for="branch_id" value="Sucursal asignada" />
            <select id="branch_id" name="branch_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Sin sucursal fija --</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id', $employee?->branch_id) == $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
        </div>

        <div class="pt-4 sm:pt-6">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="allow_remote_checkin" value="1" @checked(old('allow_remote_checkin', $employee?->allow_remote_checkin ?? false))
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="text-sm text-gray-700 font-medium">Permitir checado remoto (campo)</span>
            </label>
        </div>
    </div>
</div>

{{-- 2. DATOS FISCALES Y SEGURIDAD SOCIAL --}}
<div class="border-t pt-5 space-y-4">
    <h3 class="text-sm font-bold text-indigo-700 uppercase tracking-wider border-b pb-1">
        2. Datos Fiscales y Seguridad Social (SAT / IMSS)
    </h3>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="rfc" value="RFC (acceso móvil)" />
            <x-text-input
                id="rfc"
                name="rfc"
                type="text"
                maxlength="13"
                class="mt-1 block w-full uppercase font-mono"
                :value="old('rfc', $employee?->rfc)"
                placeholder="Ej. TOLE760101ABC"
                oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
            />
            <x-input-error :messages="$errors->get('rfc')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="curp" value="CURP (18 caracteres)" />
            <x-text-input
                id="curp"
                name="curp"
                type="text"
                maxlength="18"
                class="mt-1 block w-full uppercase font-mono"
                :value="old('curp', $employee?->curp)"
                placeholder="Ej. LUCM920509HVZCRR03"
                oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
            />
            <x-input-error :messages="$errors->get('curp')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="nss_imss" value="NSS (IMSS - 11 dígitos)" />
            <x-text-input
                id="nss_imss"
                name="nss_imss"
                type="text"
                inputmode="numeric"
                maxlength="11"
                class="mt-1 block w-full font-mono"
                :value="old('nss_imss', $employee?->nss_imss)"
                placeholder="Ej. 82129203616"
                oninput="this.value = this.value.replace(/\D/g, '')"
            />
            <x-input-error :messages="$errors->get('nss_imss')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="codigo_postal" value="Código Postal (CSF)" />
            <x-text-input
                id="codigo_postal"
                name="codigo_postal"
                type="text"
                inputmode="numeric"
                maxlength="5"
                class="mt-1 block w-full font-mono"
                :value="old('codigo_postal', $employee?->codigo_postal)"
                placeholder="Ej. 77500"
                oninput="this.value = this.value.replace(/\D/g, '')"
            />
            <x-input-error :messages="$errors->get('codigo_postal')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="regimen_fiscal" value="Régimen Fiscal" />
            <x-text-input
                id="regimen_fiscal"
                name="regimen_fiscal"
                type="text"
                maxlength="5"
                class="mt-1 block w-full font-mono"
                :value="old('regimen_fiscal', $employee?->regimen_fiscal ?? '605')"
                placeholder="605"
            />
            <x-input-error :messages="$errors->get('regimen_fiscal')" class="mt-2" />
        </div>
    </div>
</div>

{{-- 3. DATOS LABORALES Y NÓMINA --}}
<div class="border-t pt-5 space-y-4">
    <h3 class="text-sm font-bold text-indigo-700 uppercase tracking-wider border-b pb-1">
        3. Datos Laborales y Nómina
    </h3>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="hire_date" value="Fecha de ingreso" />
            <x-text-input id="hire_date" name="hire_date" type="date" class="mt-1 block w-full" :value="old('hire_date', $employee?->hire_date?->format('Y-m-d'))" />
            <x-input-error :messages="$errors->get('hire_date')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="daily_salary" value="Salario Diario ($)" />
            <x-text-input id="daily_salary" name="daily_salary" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('daily_salary', $employee?->daily_salary)" placeholder="0.00" />
            <x-input-error :messages="$errors->get('daily_salary')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="integrated_daily_salary" value="Salario Diario Integrado ($)" />
            <x-text-input id="integrated_daily_salary" name="integrated_daily_salary" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('integrated_daily_salary', $employee?->integrated_daily_salary)" placeholder="0.00" />
            <x-input-error :messages="$errors->get('integrated_daily_salary')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="contract_type" value="Tipo de contrato" />
            <select id="contract_type" name="contract_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Seleccionar --</option>
                @foreach(['Indeterminado', 'Determinado', 'Prueba', 'Capacitación inicial', 'Obra determinada'] as $opt)
                    <option value="{{ $opt }}" @selected(old('contract_type', $employee?->contract_type) === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('contract_type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="workday_type" value="Tipo de jornada" />
            <select id="workday_type" name="workday_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Seleccionar --</option>
                @foreach(['Diurna', 'Nocturna', 'Mixta', 'Reducida'] as $opt)
                    <option value="{{ $opt }}" @selected(old('workday_type', $employee?->workday_type) === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('workday_type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="payment_frequency" value="Periodicidad de pago" />
            <select id="payment_frequency" name="payment_frequency" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Seleccionar --</option>
                @foreach(['Semanal', 'Catorcenal', 'Quincenal', 'Mensual'] as $opt)
                    <option value="{{ $opt }}" @selected(old('payment_frequency', $employee?->payment_frequency) === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('payment_frequency')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="bank_name" value="Banco" />
            <x-text-input id="bank_name" name="bank_name" type="text" class="mt-1 block w-full" :value="old('bank_name', $employee?->bank_name)" placeholder="Ej. BBVA / Banorte" />
            <x-input-error :messages="$errors->get('bank_name')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="clabe" value="CLABE Interbancaria (18 dígitos)" />
            <x-text-input
                id="clabe"
                name="clabe"
                type="text"
                inputmode="numeric"
                maxlength="18"
                class="mt-1 block w-full font-mono"
                :value="old('clabe', $employee?->clabe)"
                placeholder="18 dígitos"
                oninput="this.value = this.value.replace(/\D/g, '')"
            />
            <x-input-error :messages="$errors->get('clabe')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <x-input-label for="infonavit_credit" value="No. Crédito Infonavit (si aplica)" />
            <x-text-input id="infonavit_credit" name="infonavit_credit" type="text" class="mt-1 block w-full font-mono" :value="old('infonavit_credit', $employee?->infonavit_credit)" />
            <x-input-error :messages="$errors->get('infonavit_credit')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="fonacot_credit" value="No. Crédito Fonacot (si aplica)" />
            <x-text-input id="fonacot_credit" name="fonacot_credit" type="text" class="mt-1 block w-full font-mono" :value="old('fonacot_credit', $employee?->fonacot_credit)" />
            <x-input-error :messages="$errors->get('fonacot_credit')" class="mt-2" />
        </div>
    </div>
</div>

{{-- 4. CONTACTO Y EMERGENCIAS --}}
<div class="border-t pt-5 space-y-4">
    <h3 class="text-sm font-bold text-indigo-700 uppercase tracking-wider border-b pb-1">
        4. Contacto y Emergencias
    </h3>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="phone" value="Teléfono / WhatsApp" />
            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone', $employee?->phone)" placeholder="Ej. 9981234567" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="address" value="Domicilio completo" />
            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $employee?->address)" placeholder="Calle, número, colonia, ciudad" />
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="emergency_contact_name" value="Contacto de emergencia" />
            <x-text-input id="emergency_contact_name" name="emergency_contact_name" type="text" class="mt-1 block w-full" :value="old('emergency_contact_name', $employee?->emergency_contact_name)" placeholder="Nombre completo" />
            <x-input-error :messages="$errors->get('emergency_contact_name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="emergency_contact_relationship" value="Parentesco" />
            <x-text-input id="emergency_contact_relationship" name="emergency_contact_relationship" type="text" class="mt-1 block w-full" :value="old('emergency_contact_relationship', $employee?->emergency_contact_relationship)" placeholder="Ej. Esposa / Madre" />
            <x-input-error :messages="$errors->get('emergency_contact_relationship')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="emergency_contact_phone" value="Teléfono de emergencia" />
            <x-text-input id="emergency_contact_phone" name="emergency_contact_phone" type="text" class="mt-1 block w-full" :value="old('emergency_contact_phone', $employee?->emergency_contact_phone)" />
            <x-input-error :messages="$errors->get('emergency_contact_phone')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="blood_type" value="Tipo de sangre" />
            <select id="blood_type" name="blood_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">-- Seleccionar --</option>
                @foreach(['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $bt)
                    <option value="{{ $bt }}" @selected(old('blood_type', $employee?->blood_type) === $bt)>{{ $bt }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('blood_type')" class="mt-2" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label for="allergies_notes" value="Alergias o padecimientos relevantes" />
            <x-text-input id="allergies_notes" name="allergies_notes" type="text" class="mt-1 block w-full" :value="old('allergies_notes', $employee?->allergies_notes)" placeholder="Ninguna / especificar" />
            <x-input-error :messages="$errors->get('allergies_notes')" class="mt-2" />
        </div>
    </div>
</div>

{{-- 5. BIOMETRÍA FACIAL --}}
<div class="border-t pt-5">
    @include('company.employees._face-capture', ['hasFace' => !empty($employee?->face_descriptor)])
</div>

{{-- 6. ACCESO OPCIONAL CON CORREO --}}
<div class="border-t pt-5 space-y-4">
    <p class="text-xs text-gray-500 font-medium">
        Acceso opcional con correo (déjalo vacío si el empleado entra con Código de Empresa + RFC + PIN o solo Kiosco)
    </p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <x-input-label for="email" value="Correo electrónico (opcional)" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $employee?->email)" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="$isEdit ? 'Nueva contraseña (opcional)' : 'Contraseña (opcional)'" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :placeholder="$isEdit ? 'Vacío para conservar la actual' : ''" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
    </div>
</div>