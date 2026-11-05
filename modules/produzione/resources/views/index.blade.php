{{-- Anagrafiche con filtri dipendenti e moduli per record; le azioni restano protette dal controller. --}}
@extends('layouts.app')
@section('title', $definition['title'])
@section('content')
<link rel="stylesheet" href="{{ asset('modules/produzione/production.css') }}?v={{ filemtime(public_path('modules/produzione/production.css')) }}">
<div class="production-master-page production-catalog-page">
    <div class="page-header">
        <div><h1>{{ $definition['title'] }}</h1><p>Produzione · Gestione anagrafica</p></div>
        <div class="page-count">{{ $records->total() }} record</div>
    </div>
    @if (session('status'))<div class="notice notice-ok">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="notice notice-error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if ($parents->isEmpty())
        <div class="notice">Per inserire un record, crea prima un elemento nell'anagrafica: {{ $definition['parent_label'] }}.</div>
    @endif
    <h2>{{ match ($definition['entity']) { 'reparti' => 'Nuovo reparto', 'centri-di-lavoro' => 'Nuovo centro di lavoro', 'macchine' => 'Nuova macchina' } }}</h2>
    <form method="POST" action="{{ route('produzione.'.$definition['entity'].'.store') }}" class="menu-form menu-form-grid item-create-form">
        @csrf
        @include('produzione::fields', ['record' => null])
        <button type="submit" class="primary-action">Aggiungi</button>
    </form>

    @if (in_array($definition['entity'], ['macchine', 'centri-di-lavoro', 'reparti'], true))
    <form method="GET" action="{{ route('produzione.'.$definition['entity'].'.index') }}" class="menu-form production-machine-filters" aria-label="Filtri elenco {{ $definition['title'] }}">
        <label for="machine-filter-site">Stabilimento
            <select id="machine-filter-site" name="site_id">
                <option value="">Tutti gli stabilimenti</option>
                @foreach ($filterSites as $site)
                    <option value="{{ $site->id }}" @selected((string) ($filters['site_id'] ?? '') === (string) $site->id)>{{ $site->name }}</option>
                @endforeach
            </select>
        </label>
        @if ($definition['entity'] !== 'reparti')
        <label for="machine-filter-area">Reparto
            <select id="machine-filter-area" name="area_id">
                <option value="">Tutti i reparti</option>
                @foreach ($filterAreas as $area)
                    <option value="{{ $area->id }}" data-site="{{ $area->site_id }}" @selected((string) ($filters['area_id'] ?? '') === (string) $area->id) @if(!empty($filters['site_id']) && (string) $filters['site_id'] !== (string) $area->site_id) hidden disabled @endif>{{ $area->label }}</option>
                @endforeach
            </select>
        </label>
        @endif
        @if ($definition['entity'] === 'macchine')
        <label>Collegamento<select name="is_connected"><option value="">Tutte le macchine</option><option value="1" @selected(($filters['is_connected'] ?? '') === '1')>Collegate</option><option value="0" @selected(($filters['is_connected'] ?? '') === '0')>Non collegate</option></select></label>
        @endif
        <button type="submit" class="primary-action">Filtra</button>
        <a href="{{ route('produzione.'.$definition['entity'].'.index') }}" class="secondary-action">Azzera filtri</a>
        <span class="production-filter-count">{{ $records->total() }} {{ match ($definition['entity']) { 'macchine' => 'macchine trovate', 'centri-di-lavoro' => 'centri di lavoro trovati', 'reparti' => 'reparti trovati' } }}</span>
    </form>
    @endif
    @include('produzione::master-list')
    {{ $records->links() }}
</div>
@if (in_array($definition['entity'], ['macchine', 'centri-di-lavoro'], true))
<script>
    const filterSite = document.getElementById('machine-filter-site');
    const filterArea = document.getElementById('machine-filter-area');
    const refreshAreas = () => {
        for (const option of filterArea.options) {
            if (!option.value) continue;
            const visible = !filterSite.value || option.dataset.site === filterSite.value;
            option.disabled = !visible;
            option.hidden = !visible;
        }
        if (filterArea.selectedOptions[0]?.disabled) filterArea.value = '';
    };
    filterSite.addEventListener('change', refreshAreas);
    refreshAreas();
    document.querySelectorAll('[data-work-center]').forEach(center => {
        const area = center.form.elements.namedItem('area_id');
        const refresh = () => {
            for (const option of center.options) {
                if (!option.value) continue;
                const valid = option.dataset.area === area.value;
                option.disabled = !valid;
                option.hidden = !valid;
            }
            if (center.selectedOptions[0]?.disabled) center.value = '';
            center.disabled = !area.value;
        };
        area.addEventListener('change', refresh);
        refresh();
    });
</script>
@endif
@endsection
