{{-- Cruscotto SQL di sola lettura: filtri dipendenti, riepiloghi SVG e timeline separati dallo stato dinamico. --}}
@extends('layouts.app')
@section('title', 'Statistiche macchina')
@section('content')
<link rel="stylesheet" href="{{ asset('modules/produzione/production.css') }}?v={{ filemtime(public_path('modules/produzione/production.css')) }}">
<link rel="stylesheet" href="{{ asset('modules/produzione/production-statistics.css') }}?v={{ filemtime(public_path('modules/produzione/production-statistics.css')) }}">
<div class="prd-statistics">
    <div class="page-header"><div><h1>Statistiche macchina</h1><p>Produzione · Utilizzo delle singole macchine</p></div>
        <label class="ps-data-source">Dati da analizzare<select name="data_source" form="ps-filters" id="ps-data-source"><option value="all" @selected($dataSource === 'all')>Reali e simulati</option><option value="simulated" @selected($dataSource === 'simulated')>Solo simulati</option><option value="real" @selected($dataSource === 'real')>Solo reali</option></select></label>
    </div>
    @if($errors->any())<div class="notice notice-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="ps-filter-strip">
    <form method="GET" class="menu-form ps-filters" id="ps-filters">
        <label>Stabilimento<select name="site_id"><option value="">Tutti</option>@foreach($sites as $site)<option value="{{ $site->id }}" @selected((string)($data['site_id'] ?? '') === (string)$site->id)>{{ $site->name }}</option>@endforeach</select></label>
        <label>Reparto<select name="area_id"><option value="">Tutti</option>@foreach($areas as $area)<option value="{{ $area->id }}" @selected((string)($data['area_id'] ?? '') === (string)$area->id)>{{ $area->name }}</option>@endforeach</select></label>
        <label>Macchina<select name="work_unit_id"><option value="">Seleziona una macchina…</option>@forelse($machines as $option)<option value="{{ $option->id }}" @selected($machine?->id === $option->id)>{{ $option->name }}</option>@empty<option value="">Nessuna macchina</option>@endforelse</select></label>
        <label>Anno<select name="year" id="ps-year" @disabled(!$machine || !$years) required><option value="">Seleziona…</option>@foreach($years as $year)<option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>@endforeach</select></label>
        <label>Mese<select name="month" id="ps-month" @disabled(!$machine || !$monthOptions || $selectedWeek !== null)><option value="">—</option>@foreach($monthOptions as $number)<option value="{{ $number }}" @selected($selectedMonth === $number)>{{ $months[$number] }}</option>@endforeach</select></label>
        <label>Settimana<select name="week" id="ps-week" @disabled(!$machine || !$weekOptions)><option value="">—</option>@foreach($weekOptions as $number)<option value="{{ $number }}" @selected($selectedWeek === $number)>{{ str_pad($number, 2, '0', STR_PAD_LEFT) }}</option>@endforeach</select></label>
        <label>Giorno<select name="day" id="ps-day" @disabled(!$machine || !$dayOptions || $selectedWeek !== null)><option value="">—</option>@foreach($dayOptions as $number)<option value="{{ $number }}" @selected($selectedDay === $number)>{{ $number }}</option>@endforeach</select></label>
        <div class="table-actions"><button type="submit" class="primary-action">Analizza</button><a class="secondary-action" href="{{ route('produzione.statistiche.index') }}">Azzera</a></div>
    </form>
    </div>
    <p id="ps-period-help">Le tendine mostrano solo i periodi con dati della macchina selezionata. Per analizzare una settimana lascia vuoto il mese.</p>
    <p class="ps-context">Seleziona una macchina e il periodo: solo anno; anno e mese; anno e settimana; oppure anno, mese e giorno. La settimana segue il calendario ISO (lunedì–domenica). La disponibilità è calcolata con la versione attiva del calendario indicato nell’anagrafica macchina.</p>
    @if($result)
    @php
        $n = fn($value, $digits = 2) => $value === null ? '—' : number_format($value, $digits, ',', '.');
        $days = array_values($result['days']);
        $barMax = max(1, ...array_map(fn($d) => max($d['available'] ?? 0, $d['running']), $chartDays));
        $chartWidth = max(680, count($chartDays) * 42 + 70);
        $step = ($chartWidth - 70) / max(1, count($chartDays));
        $dailyRates = array_map(fn($d) => $d['available'] !== null && $d['available'] > 0 ? 100 * $d['running'] / $d['available'] : null, $chartDays);
        $dayRates = array_map(fn($d) => $d['available'] !== null && $d['available'] > 0 ? 100 * $d['running'] / $d['available'] : null, $days);
        $rateMax = max(100, ...array_map(fn($v) => $v ?? 0, $dailyRates));
        $paths = []; $path = '';
        foreach($dailyRates as $i => $rate) {
            if ($rate === null) { if($path) $paths[] = $path; $path = ''; continue; }
            $x = 55 + ($i + .5) * $step; $y = 180 - 150 * $rate / $rateMax;
            $path .= ($path ? ' L ' : 'M ').$x.' '.$y;
        }
        if ($path) $paths[] = $path;
        $timelineDay = collect($days)->first(fn($d) => count($d['segments']) > 0)['date'] ?? $days[0]['date'];
    @endphp
    <h2>{{ $machine->code }} · {{ $machine->name }}</h2>
    <p>{{ match($period) { 'year' => 'Anno '.$selectedYear, 'month' => $months[$selectedMonth].' '.$selectedYear, 'week' => 'Settimana '.str_pad($selectedWeek ?? 0, 2, '0', STR_PAD_LEFT).' / '.$selectedYear, 'day' => 'Giorno '.$from->format('d/m/Y') } }} · {{ $from->format('d/m/Y') }}–{{ $to->format('d/m/Y') }}</p>
    <p>Calendario applicato: <strong>{{ $machine->use_standard_schedule ? 'Standard' : 'Specifico della macchina' }}</strong> · versione attiva applicata al periodo selezionato.</p>
    @if(!$result['calendarComplete'])<div class="notice">Calendario non completamente configurato nel periodo: le ore totali disponibili e l’utilizzo non sono calcolabili. I giorni senza configurazione sono indicati con “—”.</div>@endif
    @if(!$result['recordCount'])<div class="notice">Nessun dato nel periodo selezionato. L’assenza di dati non indica che la macchina fosse spenta.</div>@endif
    <div class="ps-kpis">
        <article><span>Ore disponibili</span><strong>{{ $n($result['available']) }}</strong><small>{{ $machine->use_standard_schedule ? 'Calendario standard' : 'Calendario specifico' }}</small></article>
        <article><span>Ore in lavorazione</span><strong>{{ $n($result['running']) }}</strong><small>Stato RUNNING</small></article>
        <article><span>Utilizzo</span><strong>{{ $result['utilization'] === null ? '—' : $n($result['utilization'], 1).'%' }}</strong><small>Lavorazione / ore disponibili</small></article>
        <article><span>Copertura dei dati</span><strong>{{ $n($result['coverage'], 1) }}%</strong><small>{{ $n($result['observed']) }} h osservate / {{ $n($result['duration']) }} h</small></article>
    </div>
    @if($result['utilization'] !== null && $result['utilization'] > 100)<p>Utilizzo superiore al 100%: la lavorazione supera le ore pianificate. Il valore non viene limitato artificialmente.</p>@endif
    <div class="ps-grid">
        <section class="ps-panel ps-wide"><h2>Ore disponibili e lavorate per {{ $period === 'year' ? 'mese' : 'giorno' }}</h2><p class="ps-legend"><span><i style="background:#94a3b8"></i>Disponibili</span><span><i style="background:#16a34a"></i>Lavorazione</span></p>
            <div class="ps-scroll"><svg viewBox="0 0 {{ $chartWidth }} 230" style="min-width:{{ $chartWidth }}px" role="img" aria-label="Confronto tra ore disponibili e ore di lavorazione">
                @foreach([0, .5, 1] as $tick)<line x1="50" y1="{{ 180 - 150 * $tick }}" x2="{{ $chartWidth - 10 }}" y2="{{ 180 - 150 * $tick }}" stroke="#cbd5e1"/><text x="44" y="{{ 184 - 150 * $tick }}" text-anchor="end">{{ $n($barMax * $tick, 1) }} h</text>@endforeach
                @foreach($chartDays as $i => $day)
                    @php($x = 55 + $i * $step)
                    @if($day['available'] !== null)<rect x="{{ $x }}" y="{{ 180 - 150 * $day['available'] / $barMax }}" width="{{ $step * .32 }}" height="{{ 150 * $day['available'] / $barMax }}" fill="#94a3b8"><title>{{ $day['date'] }} · disponibili {{ $n($day['available']) }} h</title></rect>@else<text x="{{ $x }}" y="174">—</text>@endif
                    <rect x="{{ $x + $step * .35 }}" y="{{ 180 - 150 * $day['running'] / $barMax }}" width="{{ $step * .32 }}" height="{{ 150 * $day['running'] / $barMax }}" fill="#16a34a"><title>{{ $day['date'] }} · lavorazione {{ $n($day['running']) }} h</title></rect>
                    <text x="{{ $x + $step * .3 }}" y="205" text-anchor="middle">{{ $day['label'] }}</text>
                @endforeach
            </svg></div>
        </section>
        <section class="ps-panel"><h2>Tempo per stato</h2>
            <div class="ps-stack" role="img" aria-label="Ripartizione degli stati sul tempo del periodo">
                @foreach($result['states'] as $state)<span style="width:{{ 100 * $state['seconds'] / max(1, $result['duration'] * 3600) }}%;background:{{ $state['color'] }}" title="{{ $state['name'] }} · {{ $n($state['seconds']/3600) }} h"></span>@endforeach
                <span class="ps-missing" style="width:{{ 100 * $result['missing'] / max(1, $result['duration']) }}%" title="Senza dati: {{ $n($result['missing']) }} h"></span>
            </div>
            <ul class="ps-state-list">@foreach($result['states'] as $state)<li><span><i style="background:{{ $state['color'] }}"></i>{{ $state['name'] }}</span><strong>{{ $n($state['seconds']/3600) }} h</strong><span>{{ $n(100 * $state['seconds'] / max(1, $result['observed'] * 3600), 1) }}%</span></li>@endforeach<li><span><i class="ps-missing"></i>Senza dati</span><strong>{{ $n($result['missing']) }} h</strong><span>—</span></li></ul>
            <p>Le percentuali degli stati si riferiscono al tempo osservato; la barra comprende anche il tempo senza dati.</p>
        </section>
        <section class="ps-panel"><h2>Qualità e continuità</h2>
            <dl class="ps-metrics"><div><dt>Tempo noto</dt><dd>{{ $n($result['observed'] - $result['unknown']) }} h</dd></div><div><dt>Stato sconosciuto</dt><dd>{{ $n($result['unknown']) }} h</dd></div><div><dt>Assenza di dati</dt><dd>{{ $n($result['missing']) }} h</dd></div><div><dt>Periodi di lavorazione</dt><dd>{{ $result['runningCount'] }}</dd></div><div><dt>Durata media lavorazione continua</dt><dd>{{ $n($result['meanRun']) }} h</dd></div></dl>
            <p>Gli intervalli aperti sono conteggiati solo fino all’ultima osservazione. “Sconosciuto” e “senza dati” restano distinti.</p>
        </section>
        <section class="ps-panel ps-wide"><h2>Andamento dell’utilizzo {{ $period === 'year' ? 'mensile' : 'giornaliero' }}</h2>
            <div class="ps-scroll"><svg viewBox="0 0 {{ $chartWidth }} 225" style="min-width:{{ $chartWidth }}px" role="img" aria-label="Andamento della percentuale giornaliera di utilizzo">
                @foreach([0, .5, 1] as $tick)<line x1="50" y1="{{ 180 - 150 * $tick }}" x2="{{ $chartWidth - 10 }}" y2="{{ 180 - 150 * $tick }}" stroke="#cbd5e1"/><text x="44" y="{{ 184 - 150 * $tick }}" text-anchor="end">{{ $n($rateMax * $tick, 0) }}%</text>@endforeach
                @foreach($paths as $path)<path d="{{ $path }}" stroke="#2563eb" stroke-width="2.5" fill="none"/>@endforeach
                @foreach($chartDays as $i => $day)
                    @php($x = 55 + ($i + .5) * $step)
                    @if($dailyRates[$i] !== null)<circle cx="{{ $x }}" cy="{{ 180 - 150 * $dailyRates[$i] / $rateMax }}" r="4" fill="#2563eb"><title>{{ $day['date'] }} · {{ $n($dailyRates[$i], 1) }}%</title></circle>@endif
                    <text x="{{ $x }}" y="205" text-anchor="middle">{{ $day['label'] }}</text>
                @endforeach
            </svg></div><p>I giorni senza calendario o con zero ore disponibili non hanno una percentuale calcolabile.</p>
        </section>
        <section class="ps-panel ps-wide"><h2>Linea temporale degli stati</h2>
            <label>Giornata<select id="ps-timeline-day">@foreach($days as $day)<option value="{{ $day['date'] }}" @selected($day['date'] === $timelineDay)>{{ $day['date'] }}</option>@endforeach</select></label>
            @foreach($days as $day)<div data-timeline-day="{{ $day['date'] }}" @if($day['date'] !== $timelineDay) hidden @endif><div class="ps-time-axis">@foreach([0,6,12,18,24] as $tick)@php($axisDay = \Carbon\CarbonImmutable::parse($day['date'], config('app.timezone'))->startOfDay())
            @php($axisTime = $tick === 24 ? $axisDay->addDay() : $axisDay->setTime($tick, 0))
            @php($axisPosition = 100 * ($axisTime->getTimestamp() - $axisDay->getTimestamp()) / $day['duration'])<span style="left:{{ $axisPosition }}%">{{ str_pad($tick, 2, '0', STR_PAD_LEFT) }}:00</span>@endforeach</div><div class="ps-timeline ps-missing" role="img" aria-label="Stati del {{ $day['date'] }}">@foreach($day['segments'] as $segment)<span tabindex="0" style="left:{{ $segment['left'] }}%;width:{{ $segment['width'] }}%;{{ !empty($segment['point']) ? 'min-width:2px;z-index:1;' : '' }}background:{{ $segment['color'] }}" title="{{ $segment['label'] }}" aria-label="{{ $segment['label'] }}"></span>@endforeach</div><p>{{ $day['date'] }} · {{ $n($day['observed']) }} ore osservate. Le zone tratteggiate sono prive di dati.</p></div>@endforeach
            <p class="ps-legend">@foreach($result['states'] as $state)<span><i style="background:{{ $state['color'] }}"></i>{{ $state['name'] }}</span>@endforeach</p>
        </section>
        <section class="ps-panel ps-wide"><h2>Durata e frequenza degli stati</h2><div class="ps-scroll"><table class="data-table"><thead><tr><th>Stato</th><th>Episodi</th><th>Ore totali</th><th>Durata media (h)</th><th>Durata massima (h)</th></tr></thead><tbody>@forelse($result['states'] as $state)<tr><td>{{ $state['name'] }}</td><td>{{ $state['count'] }}</td><td>{{ $n($state['seconds']/3600) }}</td><td>{{ $n($state['seconds']/3600/max(1, $state['count'])) }}</td><td>{{ $n($state['max']/3600) }}</td></tr>@empty<tr><td colspan="5">Nessun dato nel periodo.</td></tr>@endforelse</tbody></table></div><p>Si contano gli intervalli che intersecano il periodo; le durate sono ritagliate ai suoi estremi. Le letture puntuali MISSING sono mostrate nella timeline e non contribuiscono a durate o conteggi degli episodi.</p></section>
        <section class="ps-panel ps-wide"><h2>Interruzioni più lunghe</h2><p>Primi 10 intervalli diversi da lavorazione: comprendono anche spegnimento, attrezzaggio e stato sconosciuto.</p><div class="ps-scroll"><table class="data-table"><thead><tr><th>Stato</th><th>Dal</th><th>Al</th><th>Durata (h)</th></tr></thead><tbody>@forelse($result['interruptions'] as $episode)<tr><td>{{ $episode['name'] }}</td><td>{{ $episode['start']->format('d/m/Y H:i') }}</td><td>{{ $episode['end']->format('d/m/Y H:i') }}</td><td>{{ $n($episode['hours']) }}</td></tr>@empty<tr><td colspan="4">Nessuna interruzione rilevata nel periodo.</td></tr>@endforelse</tbody></table></div></section>
    </div>
    <details class="ps-panel"><summary>Dati giornalieri e criteri di lettura</summary><div class="ps-scroll"><table class="data-table"><thead><tr><th>Giorno</th><th>Disponibili (h)</th><th>Lavorazione (h)</th><th>Osservate (h)</th><th>Utilizzo</th></tr></thead><tbody>@foreach($days as $i => $day)<tr><td>{{ $day['date'] }}</td><td>{{ $n($day['available']) }}</td><td>{{ $n($day['running']) }}</td><td>{{ $n($day['observed']) }}</td><td>{{ $dayRates[$i] === null ? '—' : $n($dayRates[$i], 1).'%' }}</td></tr>@endforeach</tbody></table></div><p>Se il periodo comprende oggi, il tempo osservabile è conteggiato fino ad adesso; le ore disponibili restano quelle pianificate per l’intera giornata. Ore e stati sono ripartiti alle mezzanotti locali, considerando le giornate di 23 o 25 ore. Il calendario definisce ore/giorno, senza orari dei turni: non si distingue la lavorazione dentro o fuori turno. OEE, produttività e scarti richiedono altri dati e non vengono calcolati.</p></details>
    @else
    <div class="ps-kpis" data-statistics-empty>
        <article><span>Ore disponibili</span><strong>0,00</strong><small>Nessuna macchina selezionata</small></article>
        <article><span>Ore in lavorazione</span><strong>0,00</strong><small>Nessuna macchina selezionata</small></article>
        <article><span>Utilizzo</span><strong>0,0%</strong><small>Nessuna macchina selezionata</small></article>
        <article><span>Copertura dei dati</span><strong>0,0%</strong><small>Nessuna macchina selezionata</small></article>
    </div>
    <div class="notice">{{ $machines->isEmpty() ? 'Nessuna macchina presente con i filtri selezionati.' : ($machine ? 'Nessun dato storico disponibile per la macchina selezionata.' : 'Seleziona una macchina e premi Analizza per visualizzare le statistiche.') }}</div>
    @endif
</div>
<script type="application/json" id="ps-available-dates">{!! json_encode($availableDates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('modules/produzione/production-statistics.js') }}?v={{ filemtime(public_path('modules/produzione/production-statistics.js')) }}" defer></script>
@endsection
