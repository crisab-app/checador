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
        $selectedTaxRegime = preg_match('/\b(\d{3})\b/', $rawTaxRegime, $match)
            ? $match[1]
            : trim($rawTaxRegime);

        $padronStatus = strtoupper(trim((string) old('padron_status', $company->padron_status ?? '')));
        if ($padronStatus === '' && isset($company->is_padron_active)) {
            $padronStatus = $company->is_padron_active ? 'ACTIVO' : 'NO ACTIVO';
        }

        $isPadronActive = match (true) {
            old('is_padron_active') !== null => filter_var(old('is_padron_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            $padronStatus === 'ACTIVO' => true,
            $padronStatus !== '' => false,
            isset($company->is_padron_active) => (bool) $company->is_padron_active,
            default => null,
        };
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $company->name }}
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    ID: <span class="font-mono">{{ $company->visual_id }}</span> · Plan: <span class="uppercase font-semibold">{{ $company->billing_plan }}</span> · Zona horaria: {{ $company->timezone }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('company.reports.index') }}"
                   class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                    Reportes
                </a>
                <a href="{{ route('company.branches.index') }}"
                   class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                    Sucursales y GPS
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Tarjetas de Resumen --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs uppercase text-gray-500 font-semibold">Empleados Activos</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">
                        {{ $activeEmployeesCount ?? 0 }} <span class="text-sm font-normal text-gray-500">/ {{ $company->max_employees }} permitidos</span>
                    </p>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs uppercase text-gray-500 font-semibold">Sucursales (Geocercas)</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $branchesCount ?? 0 }}</p>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                    <p class="text-xs uppercase text-gray-500 font-semibold">Facturación CFDI 4.0</p>
                    <p class="text-sm font-semibold mt-2 {{ $company->rfc ? 'text-green-700' : 'text-amber-600' }}">
                        {{ $company->rfc ? 'RFC registrado: ' . $company->rfc : 'Pendiente subir CSF' }}
                    </p>
                    @if ($isPadronActive !== null)
                        <span class="inline-flex items-center mt-1.5 px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $isPadronActive ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                            Padrón: {{ $padronStatus !== '' ? $padronStatus : ($isPadronActive ? 'ACTIVO' : 'NO ACTIVO') }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Datos Fiscales + Lector de CSF --}}
            <div class="bg-white shadow-sm sm:rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-gray-800">Datos Fiscales para Facturación Mensual</h3>
                        <p class="text-xs text-gray-500">Sube tu Constancia de Situación Fiscal (PDF del SAT) para autocompletar los campos.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('company.fiscal.update') }}" enctype="multipart/form-data" class="p-6 space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- Carga de PDF --}}
                    <div class="p-4 bg-indigo-50 border border-indigo-100 rounded-lg flex flex-wrap items-center justify-between gap-4">
                        <div class="flex-1 min-w-[240px]">
                            <label for="csf_pdf" class="block text-sm font-medium text-indigo-900">
                                Constancia de Situación Fiscal (PDF)
                            </label>
                            <input id="csf_pdf" name="csf_pdf" type="file" accept="application/pdf"
                                class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700">
                            <x-input-error :messages="$errors->get('csf_pdf')" class="mt-1" />
                        </div>
                        <button type="button" id="btn-parse-csf"
                            class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            Extraer datos del PDF
                        </button>
                    </div>
                    <p id="csf-feedback" class="text-xs hidden"></p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="rfc" value="RFC *" />
                            <x-text-input id="rfc" name="rfc" type="text" class="mt-1 block w-full uppercase"
                                :value="old('rfc', $company->rfc)" required />
                            <x-input-error :messages="$errors->get('rfc')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="id_cif" value="idCIF" />
                            <x-text-input id="id_cif" name="id_cif" type="text" class="mt-1 block w-full"
                                :value="old('id_cif', $company->id_cif)" />
                            <x-input-error :messages="$errors->get('id_cif')" class="mt-1" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="legal_name" value="Denominación / Razón Social *" />
                            <x-text-input id="legal_name" name="legal_name" type="text" class="mt-1 block w-full"
                                :value="old('legal_name', $company->legal_name)" required />
                            <x-input-error :messages="$errors->get('legal_name')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label value="Estatus en el padrón (SAT)" />
                            <input type="hidden" id="padron_status" name="padron_status" value="{{ $padronStatus }}">
                            <input type="hidden" id="is_padron_active" name="is_padron_active" value="{{ $isPadronActive === null ? '' : ($isPadronActive ? '1' : '0') }}">

                            <div id="padron-status-box"
                                class="mt-1 flex items-center justify-between gap-2 px-3 py-2 rounded-md border text-sm font-medium shadow-sm {{ $isPadronActive === true ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($isPadronActive === false ? 'bg-red-50 border-red-200 text-red-800' : 'bg-gray-50 border-gray-300 text-gray-500') }}">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span id="padron-status-dot"
                                        class="w-2.5 h-2.5 rounded-full shrink-0 {{ $isPadronActive === true ? 'bg-emerald-500' : ($isPadronActive === false ? 'bg-red-500' : 'bg-gray-400') }}"></span>
                                    <span id="padron-status-text" class="truncate">
                                        {{ $padronStatus !== '' ? $padronStatus : 'Pendiente extraer de la CSF' }}
                                    </span>
                                </div>
                                <span id="padron-status-badge"
                                    class="{{ $isPadronActive === null ? 'hidden' : 'shrink-0 px-2 py-0.5 text-[11px] font-semibold rounded-full ' . ($isPadronActive ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800') }}">
                                    {{ $isPadronActive === true ? 'Activo' : ($isPadronActive === false ? 'No activo' : '') }}
                                </span>
                            </div>
                            <x-input-error :messages="$errors->get('padron_status')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="tax_regime" value="Régimen Fiscal (SAT) *" />
                            <select id="tax_regime" name="tax_regime" required
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="" @selected($selectedTaxRegime === '')>-- Selecciona un régimen fiscal --</option>
                                @foreach ($taxRegimes as $code => $label)
                                    <option value="{{ $code }}" @selected($selectedTaxRegime === (string) $code)>
                                        {{ $code }} - {{ $label }}
                                    </option>
                                @endforeach
                                @if ($selectedTaxRegime !== '' && !array_key_exists($selectedTaxRegime, $taxRegimes))
                                    <option value="{{ $selectedTaxRegime }}" selected>
                                        {{ $selectedTaxRegime }} (valor registrado)
                                    </option>
                                @endif
                            </select>
                            <div id="detected-regimes-box" class="hidden mt-2 text-xs text-gray-600">
                                <span class="font-medium">Regímenes detectados en la CSF:</span>
                                <div id="detected-regimes-list" class="flex flex-wrap gap-1.5 mt-1"></div>
                            </div>
                            <x-input-error :messages="$errors->get('tax_regime')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="postal_code" value="Código Postal Fiscal *" />
                            <x-text-input id="postal_code" name="postal_code" type="text" class="mt-1 block w-full"
                                :value="old('postal_code', $company->postal_code)" required />
                            <x-input-error :messages="$errors->get('postal_code')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="cfdi_use" value="Uso de CFDI *" />
                            <select id="cfdi_use" name="cfdi_use"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                <option value="G03" @selected(old('cfdi_use', $company->cfdi_use) === 'G03')>G03 - Gastos en general</option>
                                <option value="G01" @selected(old('cfdi_use', $company->cfdi_use) === 'G01')>G01 - Adquisición de mercancías</option>
                                <option value="S01" @selected(old('cfdi_use', $company->cfdi_use) === 'S01')>S01 - Sin efectos fiscales</option>
                            </select>
                            <x-input-error :messages="$errors->get('cfdi_use')" class="mt-1" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="fiscal_address" value="Domicilio Fiscal Completo *" />
                            <textarea id="fiscal_address" name="fiscal_address" rows="2" required
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">{{ old('fiscal_address', $company->fiscal_address) }}</textarea>
                            <x-input-error :messages="$errors->get('fiscal_address')" class="mt-1" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>Guardar Datos Fiscales</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const TAX_REGIMES = @json($taxRegimes);

        function updatePadronStatus(rawStatus, rawIsActive) {
            const statusInput = document.getElementById('padron_status');
            const activeInput = document.getElementById('is_padron_active');
            const box = document.getElementById('padron-status-box');
            const dot = document.getElementById('padron-status-dot');
            const text = document.getElementById('padron-status-text');
            const badge = document.getElementById('padron-status-badge');

            const status = rawStatus ? String(rawStatus).trim().toUpperCase() : '';
            let isActive = null;

            if (typeof rawIsActive === 'boolean') {
                isActive = rawIsActive;
            } else if (status === 'ACTIVO') {
                isActive = true;
            } else if (status !== '') {
                isActive = false;
            }

            statusInput.value = status;
            activeInput.value = isActive === null ? '' : (isActive ? '1' : '0');

            if (isActive === true) {
                box.className = 'mt-1 flex items-center justify-between gap-2 px-3 py-2 rounded-md border text-sm font-medium shadow-sm bg-emerald-50 border-emerald-200 text-emerald-800';
                dot.className = 'w-2.5 h-2.5 rounded-full shrink-0 bg-emerald-500';
                text.textContent = status || 'ACTIVO';
                badge.className = 'shrink-0 px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-800';
                badge.textContent = 'Activo';
            } else if (isActive === false) {
                box.className = 'mt-1 flex items-center justify-between gap-2 px-3 py-2 rounded-md border text-sm font-medium shadow-sm bg-red-50 border-red-200 text-red-800';
                dot.className = 'w-2.5 h-2.5 rounded-full shrink-0 bg-red-500';
                text.textContent = status || 'NO ACTIVO';
                badge.className = 'shrink-0 px-2 py-0.5 text-[11px] font-semibold rounded-full bg-red-100 text-red-800';
                badge.textContent = 'No activo';
            } else {
                box.className = 'mt-1 flex items-center justify-between gap-2 px-3 py-2 rounded-md border text-sm font-medium shadow-sm bg-gray-50 border-gray-300 text-gray-500';
                dot.className = 'w-2.5 h-2.5 rounded-full shrink-0 bg-gray-400';
                text.textContent = 'Pendiente extraer de la CSF';
                badge.className = 'hidden';
                badge.textContent = '';
            }
        }

        function selectTaxRegime(rawCode) {
            if (!rawCode) return;
            const str = String(rawCode).trim();
            const match = str.match(/\b(\d{3})\b/);
            const code = match ? match[1] : str;
            const select = document.getElementById('tax_regime');

            const exists = Array.from(select.options).some(opt => opt.value === code);
            if (!exists) {
                const opt = document.createElement('option');
                opt.value = code;
                opt.textContent = TAX_REGIMES[code] ? `${code} - ${TAX_REGIMES[code]}` : `${code} - Código SAT`;
                select.appendChild(opt);
            }
            select.value = code;
        }

        function renderDetectedRegimes(regimes) {
            const box = document.getElementById('detected-regimes-box');
            const list = document.getElementById('detected-regimes-list');
            list.replaceChildren();

            const uniqueCodes = [...new Set(
                (Array.isArray(regimes) ? regimes : [])
                    .map(r => {
                        const m = String(r).trim().match(/\b(\d{3})\b/);
                        return m ? m[1] : String(r).trim();
                    })
                    .filter(Boolean)
            )];

            if (uniqueCodes.length <= 1) {
                box.classList.add('hidden');
                return;
            }

            uniqueCodes.forEach(code => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'px-2 py-0.5 rounded-md border border-indigo-200 bg-indigo-50 text-indigo-800 hover:bg-indigo-100 font-medium';
                btn.textContent = TAX_REGIMES[code] ? `${code} · ${TAX_REGIMES[code]}` : code;
                btn.addEventListener('click', () => selectTaxRegime(code));
                list.appendChild(btn);
            });

            box.classList.remove('hidden');
        }

        document.getElementById('btn-parse-csf').addEventListener('click', async () => {
            const btn = document.getElementById('btn-parse-csf');
            const fileInput = document.getElementById('csf_pdf');
            const feedback = document.getElementById('csf-feedback');

            if (!fileInput.files.length) {
                feedback.textContent = 'Selecciona primero el archivo PDF de tu CSF.';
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
                const res = await fetch('{{ route('company.fiscal.parse') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });

                const isJson = res.headers.get('content-type')?.includes('application/json');
                const json = isJson ? await res.json() : null;

                if (!res.ok || !(json?.ok || json?.success)) {
                    const validationError = json?.errors ? Object.values(json.errors).flat()[0] : null;
                    const msg = validationError || json?.message || json?.error || (res.status === 419
                        ? 'Tu sesión expiró. Recarga la página e intenta de nuevo.'
                        : 'Error al procesar el PDF.');
                    throw new Error(msg);
                }

                const d = json.data || {};
                if (d.rfc) document.getElementById('rfc').value = d.rfc;
                if (d.id_cif) document.getElementById('id_cif').value = d.id_cif;
                if (d.legal_name) document.getElementById('legal_name').value = d.legal_name;
                updatePadronStatus(d.padron_status, d.is_padron_active);

                const primaryRegime = d.tax_regime || (Array.isArray(d.detected_regimes) ? d.detected_regimes[0] : null);
                if (primaryRegime) selectTaxRegime(primaryRegime);
                renderDetectedRegimes(d.detected_regimes);

                if (d.postal_code) document.getElementById('postal_code').value = d.postal_code;
                if (d.fiscal_address) document.getElementById('fiscal_address').value = d.fiscal_address;

                const statusInfo = d.padron_status ? ` (Estatus en padrón: ${d.padron_status})` : '';
                if (d.is_padron_active === false) {
                    feedback.textContent = `Datos extraídos${statusInfo}. Verifica el estatus fiscal, los espacios y haz clic en Guardar Datos Fiscales.`;
                    feedback.className = 'text-xs text-amber-700 font-medium';
                } else {
                    feedback.textContent = `Datos extraídos correctamente${statusInfo}. Revisa espacios y ortografía antes de hacer clic en Guardar Datos Fiscales.`;
                    feedback.className = 'text-xs text-green-700 font-medium';
                }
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