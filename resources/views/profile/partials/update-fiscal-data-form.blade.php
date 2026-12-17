@php
    $satRegimes = \App\Services\CsfParserService::satTaxRegimes();
    $padronStatus = old('capital_regime', $company->capital_regime ?? '');
    $isPadronActive = strtoupper((string) $padronStatus) === 'ACTIVO';
    $selectedRegime = old('tax_regime', $company->tax_regime);
@endphp

<section id="datos-fiscales">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Datos Fiscales para Facturación Mensual (CFDI 4.0)
        </h2>
        <p class="mt-1 text-sm text-gray-600">
            Sube tu Constancia de Situación Fiscal (PDF del SAT) para autocompletar tus datos y validar que tu estatus sea ACTIVO.
        </p>
    </header>

    @if (session('fiscal_status'))
        <div class="mt-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('fiscal_status') }}
        </div>
    @endif

    {{-- Bloque para cargar y extraer el PDF --}}
    <div class="mt-5 p-4 rounded-xl bg-indigo-50/70 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex-1">
            <label for="csf_pdf" class="block text-sm font-semibold text-indigo-950 mb-1.5">
                Constancia de Situación Fiscal (PDF)
            </label>
            <input type="file" id="csf_pdf" accept="application/pdf"
                class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
        </div>
        <button type="button" id="btn-parse-csf"
            class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition shrink-0">
            Extraer datos del PDF
        </button>
    </div>

    <p id="csf-feedback" class="mt-2 text-sm hidden"></p>

    <form method="POST" action="{{ route('company.fiscal.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="rfc" value="RFC *" />
                <x-text-input id="rfc" name="rfc" type="text" class="mt-1 block w-full uppercase"
                    :value="old('rfc', $company->rfc)" required maxlength="13" />
                <x-input-error :messages="$errors->get('rfc')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="id_cif" value="idCIF" />
                <x-text-input id="id_cif" name="id_cif" type="text" class="mt-1 block w-full"
                    :value="old('id_cif', $company->id_cif)" />
                <x-input-error :messages="$errors->get('id_cif')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="legal_name" value="Denominación / Razón Social *" />
            <x-text-input id="legal_name" name="legal_name" type="text" class="mt-1 block w-full"
                :value="old('legal_name', $company->legal_name)" required />
            <x-input-error :messages="$errors->get('legal_name')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Estatus en el Padrón (reemplaza Régimen Capital) --}}
            <div>
                <x-input-label value="Estatus en el Padrón (SAT) *" />
                <input type="hidden" id="capital_regime" name="capital_regime" value="{{ $padronStatus }}">

                <div id="padron-badge" class="mt-1 flex items-center gap-2 px-3 py-2 rounded-md border text-sm font-semibold
                    @if($isPadronActive) border-emerald-300 bg-emerald-50 text-emerald-800
                    @elseif(!empty($padronStatus)) border-red-300 bg-red-50 text-red-800
                    @else border-gray-300 bg-gray-50 text-gray-500 font-normal @endif">
                    @if($isPadronActive)
                        <span>✓ ACTIVO (Constancia válida)</span>
                    @elseif(!empty($padronStatus))
                        <span>✕ {{ $padronStatus }} (No válida para facturar)</span>
                    @else
                        <span>Sube tu CSF para validar estatus ACTIVO</span>
                    @endif
                </div>
                <x-input-error :messages="$errors->get('capital_regime')" class="mt-2" />
            </div>

            {{-- Catálogo oficial de Regímenes Fiscales SAT --}}
            <div>
                <x-input-label for="tax_regime" value="Régimen Fiscal *" />
                <select id="tax_regime" name="tax_regime" required
                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    <option value="">-- Selecciona tu régimen fiscal --</option>
                    @foreach($satRegimes as $code => $label)
                        <option value="{{ $code }}" @selected((string) $selectedRegime === (string) $code)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <p id="detected-regimes-hint" class="mt-1 text-xs text-indigo-700 hidden"></p>
                <x-input-error :messages="$errors->get('tax_regime')" class="mt-2" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="postal_code" value="Código Postal Fiscal *" />
                <x-text-input id="postal_code" name="postal_code" type="text" class="mt-1 block w-full"
                    :value="old('postal_code', $company->postal_code)" required maxlength="5" />
                <x-input-error :messages="$errors->get('postal_code')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="cfdi_use" value="Uso de CFDI *" />
                <select id="cfdi_use" name="cfdi_use" required
                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    <option value="G03" @selected(old('cfdi_use', $company->cfdi_use ?? 'G03') === 'G03')>G03 - Gastos en general</option>
                    <option value="G01" @selected(old('cfdi_use', $company->cfdi_use) === 'G01')>G01 - Adquisición de mercancías</option>
                    <option value="S01" @selected(old('cfdi_use', $company->cfdi_use) === 'S01')>S01 - Sin efectos fiscales</option>
                </select>
                <x-input-error :messages="$errors->get('cfdi_use')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="fiscal_address" value="Domicilio Fiscal Completo *" />
            <textarea id="fiscal_address" name="fiscal_address" rows="2" required
                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">{{ old('fiscal_address', $company->fiscal_address) }}</textarea>
            <x-input-error :messages="$errors->get('fiscal_address')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end pt-2">
            <x-primary-button>Guardar Datos Fiscales</x-primary-button>
        </div>
    </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('btn-parse-csf');
    const fileInput = document.getElementById('csf_pdf');
    const feedback = document.getElementById('csf-feedback');
    const badge = document.getElementById('padron-badge');
    const hint = document.getElementById('detected-regimes-hint');

    if (!btn) return;

    btn.addEventListener('click', async () => {
        if (!fileInput.files.length) {
            feedback.textContent = 'Primero selecciona el archivo PDF de tu constancia.';
            feedback.className = 'mt-2 text-sm text-red-600 font-medium';
            return;
        }

        const formData = new FormData();
        formData.append('csf_pdf', fileInput.files[0]);

        btn.disabled = true;
        btn.textContent = 'Extrayendo...';
        feedback.className = 'mt-2 text-sm hidden';

        try {
            const response = await fetch('{{ route("company.fiscal.parse") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo procesar el archivo PDF.');
            }

            const d = result.data;
            if (d.rfc) document.getElementById('rfc').value = d.rfc;
            if (d.id_cif) document.getElementById('id_cif').value = d.id_cif;
            if (d.legal_name) document.getElementById('legal_name').value = d.legal_name;
            if (d.postal_code) document.getElementById('postal_code').value = d.postal_code;
            if (d.fiscal_address) document.getElementById('fiscal_address').value = d.fiscal_address;

            // Estatus en el padrón
            const status = (d.padron_status || '').toUpperCase();
            document.getElementById('capital_regime').value = status;
            if (status === 'ACTIVO') {
                badge.className = 'mt-1 flex items-center gap-2 px-3 py-2 rounded-md border border-emerald-300 bg-emerald-50 text-emerald-800 text-sm font-semibold';
                badge.innerHTML = '<span>✓ ACTIVO (Constancia válida)</span>';
            } else {
                badge.className = 'mt-1 flex items-center gap-2 px-3 py-2 rounded-md border border-red-300 bg-red-50 text-red-800 text-sm font-semibold';
                badge.innerHTML = `<span>✕ ${status || 'NO DETECTADO'} (No válida para facturar)</span>`;
            }

            // Régimen fiscal y aviso si tiene varios
            if (d.tax_regime) {
                document.getElementById('tax_regime').value = d.tax_regime;
            }
            if (Array.isArray(d.detected_regimes) && d.detected_regimes.length > 1) {
                hint.textContent = `Regímenes detectados en tu CSF: ${d.detected_regimes.join(', ')}. Verifica cuál usas para facturar.`;
                hint.classList.remove('hidden');
            } else {
                hint.classList.add('hidden');
            }

            feedback.textContent = 'Datos extraídos correctamente. Verifica tu régimen fiscal y haz clic en Guardar Datos Fiscales.';
            feedback.className = 'mt-2 text-sm text-emerald-700 font-medium';
        } catch (err) {
            feedback.textContent = err.message;
            feedback.className = 'mt-2 text-sm text-red-600 font-medium';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Extraer datos del PDF';
        }
    });
});
</script>