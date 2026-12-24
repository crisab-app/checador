<x-app-layout>
    @php
        $taxRegimes = [
            '601' => 'General de Ley Personas Morales',
            '603' => 'Personas Morales con Fines no Lucrativos',
            '605' => 'Sueldos y Salarios e Ingresos Asimilados a Salarios',
            '606' => 'Arrendamiento',
            '607' => 'Régimen de Enajenación o Adquisición de Bienes',
            '608' => 'Demás ingresos',
            '610' => 'Residentes en el Extranjero sin Establecimiento Permanente en México',
            '611' => 'Ingresos por Dividendos (socios y accionistas)',
            '612' => 'Personas Físicas con Actividades Empresariales y Profesionales',
            '614' => 'Ingresos por intereses',
            '615' => 'Régimen de los ingresos por obtención de premios',
            '616' => 'Sin obligaciones fiscales',
            '620' => 'Sociedades Cooperativas de Producción que optan por diferir sus ingresos',
            '621' => 'Incorporación Fiscal',
            '622' => 'Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
            '623' => 'Opcional para Grupos de Sociedades',
            '624' => 'Coordinados',
            '625' => 'Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
            '626' => 'Régimen Simplificado de Confianza',
        ];

        $rawTaxRegime = (string) old('tax_regime', $company->tax_regime);
        $selectedTaxRegime = preg_match('/\b(\d{3})\b/', $rawTaxRegime, $m) ? $m[1] : trim($rawTaxRegime);

        $padronStatus = mb_strtoupper(trim((string) old('capital_regime', $company->capital_regime ?? '')), 'UTF-8');
        $isPadronActive = match (true) {
            $padronStatus === 'ACTIVO' => true,
            $padronStatus !== '' => false,
            default => null,
        };
    @endphp

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Editar Empresa — {{ $company->name }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    ID Visual: <span class="font-mono">{{ $company->visual_id }}</span> · Estado: {{ $company->is_active ? 'Activa' : 'Suspendida' }}
                </p>
            </div>
            <a href="{{ route('superadmin.companies.index') }}"
               class="text-sm text-gray-600 hover:text-gray-900 underline">
                ← Volver al listado
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Formulario principal: Empresa + Datos Fiscales + Correo Admin --}}
            <form method="POST" action="{{ route('superadmin.companies.update', $company) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Sección 1: Datos Generales --}}
                <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="text-base font-semibold text-gray-800">1. Datos de la Empresa</h3>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <x-input-label for="company_name" value="Nombre de la Empresa *" />
                            <x-text-input id="company_name" name="company_name" type="text" class="mt-1 block w-full"
                                :value="old('company_name', $company->name)" required />
                            <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="phone" value="Teléfono de Contacto" />
                            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full"
                                :value="old('phone', $company->phone)" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="country" value="País *" />
                            <x-text-input id="country" name="country" type="text" class="mt-1 block w-full"
                                :value="old('country', $company->country)" required />
                            <x-input-error :messages="$errors->get('country')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="timezone" value="Zona Horaria *" />
                            <select id="timezone" name="timezone"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach ([
                                    'America/Cancun' => 'America/Cancun (Quintana Roo)',
                                    'America/Mexico_City' => 'America/Mexico_City (Centro)',
                                    'America/Monterrey' => 'America/Monterrey (Norte)',
                                    'America/Tijuana' => 'America/Tijuana (Pacífico)',
                                    'America/Merida' => 'America/Merida (Sureste)',
                                ] as $tz => $tzLabel)
                                    <option value="{{ $tz }}" @selected(old('timezone', $company->timezone) === $tz)>{{ $tzLabel }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('timezone')" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="billing_plan" value="Plan *" />
                                <select id="billing_plan" name="billing_plan"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="trial" @selected(old('billing_plan', $company->billing_plan) === 'trial')>Trial</option>
                                    <option value="basic" @selected(old('billing_plan', $company->billing_plan) === 'basic')>Básico</option>
                                    <option value="pro" @selected(old('billing_plan', $company->billing_plan) === 'pro')>Pro</option>
                                </select>
                                <x-input-error :messages="$errors->get('billing_plan')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="max_employees" value="Límite Emp. *" />
                                <x-text-input id="max_employees" name="max_employees" type="number" min="1" max="10000"
                                    class="mt-1 block w-full" :value="old('max_employees', $company->max_employees)" required />
                                <x-input-error :messages="$errors->get('max_employees')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Sección 2: Datos Fiscales + Reemplazo de CSF --}}
                <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="text-base font-semibold text-gray-800">2. Datos Fiscales (CFDI 4.0)</h3>
                        <p class="text-xs text-gray-500">Puedes editar los campos directamente o cargar una nueva CSF para actualizarlos.</p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="p-4 bg-indigo-50 border border-indigo-100 rounded-lg flex flex-wrap items-center justify-between gap-4">
                            <div class="flex-1 min-w-[240px]">
                                <label for="csf_pdf" class="block text-sm font-medium text-indigo-900">
                                    Actualizar desde CSF (PDF)
                                </label>
                                <input id="csf_pdf" name="csf_pdf" type="file" accept="application/pdf"
                                    class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                                <x-input-error :messages="$errors->get('csf_pdf')" class="mt-1" />
                            </div>
                            <button type="button" id="btn-parse-csf"
                                class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 disabled:opacity-50">
                                Extraer datos del PDF
                            </button>
                        </div>
                        <p id="csf-feedback" class="text-xs hidden"></p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="rfc" value="RFC" />
                                <x-text-input id="rfc" name="rfc" type="text" class="mt-1 block w-full uppercase"
                                    :value="old('rfc', $company->rfc)" />
                                <x-input-error :messages="$errors->get('rfc')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="id_cif" value="idCIF" />
                                <x-text-input id="id_cif" name="id_cif" type="text" class="mt-1 block w-full"
                                    :value="old('id_cif', $company->id_cif)" />
                                <x-input-error :messages="$errors->get('id_cif')" class="mt-1" />
                            </div>

                            <div class="md:col-span-2">
                                <x-input-label for="legal_name" value="Denominación / Razón Social" />
                                <x-text-input id="legal_name" name="legal_name" type="text" class="mt-1 block w-full"
                                    :value="old('legal_name', $company->legal_name)" />
                                <x-input-error :messages="$errors->get('legal_name')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="capital_regime" value="Estatus en el padrón (SAT)" />
                                <x-text-input id="capital_regime" name="capital_regime" type="text" class="mt-1 block w-full uppercase"
                                    :value="$padronStatus" placeholder="ACTIVO" />
                                <x-input-error :messages="$errors->get('capital_regime')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="tax_regime" value="Régimen Fiscal (SAT)" />
                                <select id="tax_regime" name="tax_regime"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                    <option value="" @selected($selectedTaxRegime === '')>-- Selecciona un régimen fiscal --</option>
                                    @foreach ($taxRegimes as $code => $label)
                                        <option value="{{ $code }}" @selected($selectedTaxRegime === (string) $code)>
                                            {{ $code }} - {{ $label }}
                                        </option>
                                    @endforeach
                                    @if ($selectedTaxRegime !== '' && !array_key_exists($selectedTaxRegime, $taxRegimes))
                                        <option value="{{ $selectedTaxRegime }}" selected>{{ $selectedTaxRegime }}</option>
                                    @endif
                                </select>
                                <x-input-error :messages="$errors->get('tax_regime')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="postal_code" value="Código Postal Fiscal" />
                                <x-text-input id="postal_code" name="postal_code" type="text" class="mt-1 block w-full"
                                    :value="old('postal_code', $company->postal_code)" />
                                <x-input-error :messages="$errors->get('postal_code')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="cfdi_use" value="Uso de CFDI" />
                                <select id="cfdi_use" name="cfdi_use"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                    <option value="G03" @selected(old('cfdi_use', $company->cfdi_use) === 'G03')>G03 - Gastos en general</option>
                                    <option value="G01" @selected(old('cfdi_use', $company->cfdi_use) === 'G01')>G01 - Adquisición de mercancías</option>
                                    <option value="S01" @selected(old('cfdi_use', $company->cfdi_use) === 'S01')>S01 - Sin efectos fiscales</option>
                                </select>
                                <x-input-error :messages="$errors->get('cfdi_use')" class="mt-1" />
                            </div>

                            <div class="md:col-span-2">
                                <x-input-label for="fiscal_address" value="Domicilio Fiscal Completo" />
                                <textarea id="fiscal_address" name="fiscal_address" rows="2"
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">{{ old('fiscal_address', $company->fiscal_address) }}</textarea>
                                <x-input-error :messages="$errors->get('fiscal_address')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Sección 3: Datos del Administrador --}}
                @if ($admin)
                    <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                            <h3 class="text-base font-semibold text-gray-800">3. Administrador de la Empresa</h3>
                            <p class="text-xs text-gray-500">Si cambias el correo, el usuario deberá volver a iniciar sesión con el correo nuevo.</p>
                        </div>

                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <x-input-label for="admin_name" value="Nombre Completo *" />
                                <x-text-input id="admin_name" name="admin_name" type="text" class="mt-1 block w-full"
                                    :value="old('admin_name', $admin->name)" required />
                                <x-input-error :messages="$errors->get('admin_name')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="admin_email" value="Correo Electrónico *" />
                                <x-text-input id="admin_email" name="admin_email" type="email" class="mt-1 block w-full"
                                    :value="old('admin_email', $admin->email)" required />
                                <x-input-error :messages="$errors->get('admin_email')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                @endif

                <div class="flex justify-end gap-3">
                    <a href="{{ route('superadmin.companies.index') }}"
                       class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-md text-sm font-medium hover:bg-gray-50">
                        Cancelar
                    </a>
                    <x-primary-button>Guardar Cambios</x-primary-button>
                </div>
            </form>

            {{-- Formulario separado: Restablecer contraseña del Admin Empresa --}}
            @if ($admin)
                <div class="bg-white shadow-sm sm:rounded-xl border border-amber-200 overflow-hidden">
                    <div class="px-6 py-4 bg-amber-50 border-b border-amber-200">
                        <h3 class="text-base font-semibold text-amber-900">Restablecer Acceso del Administrador</h3>
                        <p class="text-xs text-amber-800">Cuenta: <strong>{{ $admin->email }}</strong></p>
                    </div>

                    <div class="p-6 space-y-5">
                        <form method="POST" action="{{ route('superadmin.companies.admin-password', $company) }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="action" value="manual">

                            <div>
                                <x-input-label for="admin_password" value="Nueva Contraseña Temporal *" />
                                <x-text-input id="admin_password" name="admin_password" type="password" class="mt-1 block w-full"
                                    placeholder="Mínimo 8 caracteres" required />
                                <x-input-error :messages="$errors->get('admin_password')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="admin_password_confirmation" value="Confirmar Contraseña *" />
                                <x-text-input id="admin_password_confirmation" name="admin_password_confirmation" type="password" class="mt-1 block w-full"
                                    placeholder="Repite la contraseña" required />
                            </div>

                            <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2">
                                <button type="submit"
                                    class="px-4 py-2 bg-amber-600 text-white text-sm font-medium rounded-md hover:bg-amber-700">
                                    Asignar nueva contraseña
                                </button>
                            </div>
                        </form>

                        <div class="border-t border-gray-200 pt-4 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-gray-600">
                                O envía un correo con enlace seguro para que el cliente elija su propia contraseña:
                            </p>
                            <form method="POST" action="{{ route('superadmin.companies.admin-password', $company) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="send_link">
                                <button type="submit"
                                    class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                    Enviar enlace de recuperación por correo
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <script>
        document.getElementById('btn-parse-csf').addEventListener('click', async () => {
            const btn = document.getElementById('btn-parse-csf');
            const fileInput = document.getElementById('csf_pdf');
            const feedback = document.getElementById('csf-feedback');

            if (!fileInput.files.length) {
                feedback.textContent = 'Selecciona primero el archivo PDF de la CSF.';
                feedback.className = 'text-xs text-red-600';
                return;
            }

            const formData = new FormData();
            formData.append('csf_pdf', fileInput.files[0]);

            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Extrayendo...';
            feedback.textContent = 'Leyendo Constancia de Situación Fiscal...';
            feedback.className = 'text-xs text-indigo-700';

            try {
                const res = await fetch('{{ route('superadmin.companies.parse-csf') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });

                const json = res.headers.get('content-type')?.includes('application/json') ? await res.json() : null;
                if (!res.ok || !(json?.ok || json?.success)) {
                    throw new Error(json?.message || 'Error al procesar el PDF.');
                }

                const d = json.data || {};
                if (d.rfc) document.getElementById('rfc').value = d.rfc;
                if (d.id_cif) document.getElementById('id_cif').value = d.id_cif;
                if (d.legal_name) document.getElementById('legal_name').value = d.legal_name;
                if (d.padron_status) document.getElementById('capital_regime').value = String(d.padron_status).toUpperCase();
                if (d.tax_regime) {
                    const match = String(d.tax_regime).match(/\b(\d{3})\b/);
                    if (match) document.getElementById('tax_regime').value = match[1];
                }
                if (d.postal_code) document.getElementById('postal_code').value = d.postal_code;
                if (d.fiscal_address) document.getElementById('fiscal_address').value = d.fiscal_address;

                feedback.textContent = 'Datos extraídos. Revisa los campos y haz clic en Guardar Cambios.';
                feedback.className = 'text-xs text-green-700 font-medium';
            } catch (err) {
                feedback.textContent = err.message || 'No se pudo procesar el archivo.';
                feedback.className = 'text-xs text-red-600';
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        });
    </script>
</x-app-layout>