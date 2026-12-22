@php
    $tabClass = fn (bool $isActive) => $isActive
        ? 'border-indigo-600 text-indigo-700 font-semibold'
        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium';
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 mb-6">
    <nav class="-mb-px flex gap-5 overflow-x-auto text-sm" aria-label="Navegación de reportes">
        <a href="{{ route('company.reports.index') }}"
           class="whitespace-nowrap border-b-2 pb-3 px-1 transition {{ $tabClass($active === 'index') }}">
            Inicio
        </a>
        <a href="{{ route('company.reports.daily') }}"
           class="whitespace-nowrap border-b-2 pb-3 px-1 transition {{ $tabClass($active === 'daily') }}">
            Día
        </a>
        <a href="{{ route('company.reports.log') }}"
           class="whitespace-nowrap border-b-2 pb-3 px-1 transition {{ $tabClass($active === 'log') }}">
            Lista / Bitácora
        </a>
    </nav>

    <div class="flex items-center gap-2 pb-2">
        <a href="{{ route('company.reports.export.summary', array_filter(['from' => $exportFrom ?? null, 'to' => $exportTo ?? null, 'branch_id' => $exportBranchId ?? null])) }}"
           class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">
            CSV Resumen
        </a>
        <a href="{{ route('company.reports.export.detail', array_filter(['from' => $exportFrom ?? null, 'to' => $exportTo ?? null, 'branch_id' => $exportBranchId ?? null])) }}"
           class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
            CSV Detalle
        </a>
    </div>
</div>