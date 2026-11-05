{{-- Modifica solo l’ultima versione; lo storico delle settimane è consultabile senza azioni di modifica. --}}
@extends('layouts.app')
@section('title', 'Calendari macchina')
@section('content')
<link rel="stylesheet" href="{{ asset('modules/produzione/production.css') }}?v={{ filemtime(public_path('modules/produzione/production.css')) }}">
@php
    $days = [1 => 'Lunedì', 2 => 'Martedì', 3 => 'Mercoledì', 4 => 'Giovedì', 5 => 'Venerdì', 6 => 'Sabato', 7 => 'Domenica'];
    $formatDate = fn ($value) => $value ? \Carbon\CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format('d/m/Y H:i:s') : '—';
@endphp
<div class="production-master-page production-catalog-page production-schedules-page">
    <div class="page-header"><div><h1>Calendari macchina</h1><p>Produzione · Disponibilità settimanale</p></div></div>
    @if(session('status'))<div class="notice notice-ok">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="notice notice-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <nav class="table-actions schedule-tabs" aria-label="Tipo di calendario">
        <a class="{{ $scope === 'standard' ? 'primary-action' : 'secondary-action' }}" href="{{ route('produzione.calendari.index') }}" @if($scope === 'standard') aria-current="page" @endif>Calendario standard</a>
        <a class="{{ $scope === 'machine' ? 'primary-action' : 'secondary-action' }}" href="{{ route('produzione.calendari.index', ['scope' => 'machine']) }}" @if($scope === 'machine') aria-current="page" @endif>Calendario specifico macchina</a>
    </nav>
    @if($scope === 'machine')
    <form method="GET" class="menu-form production-machine-filters">
        <input type="hidden" name="scope" value="machine">
        <label>Macchina<select name="work_unit_id" required><option value="">Seleziona una macchina…</option>@foreach($machines as $machine)<option value="{{ $machine->id }}" @selected((string)$machineId === (string)$machine->id)>{{ $machine->code }} · {{ $machine->name }}</option>@endforeach</select></label>
        <button class="primary-action" type="submit">Apri calendario</button>
    </form>
    @endif
    @if($scope === 'standard' || $selectedMachine)
        <h2>{{ $scope === 'standard' ? 'Calendario standard' : $selectedMachine->code.' · '.$selectedMachine->name }}</h2>
        @if($scope === 'standard')
            <p>Condiviso dalle macchine con “Calendario standard” attivo nell’anagrafica.</p>
        @elseif($selectedMachine->use_standard_schedule)
            <div class="notice">Questa macchina usa attualmente il calendario standard. Il suo calendario specifico verrà applicato quando selezionerai “Specifico” nella pagina Macchine.</div>
        @else
            <p>La macchina è impostata per utilizzare questo calendario specifico.</p>
        @endif
        <div class="schedule-current-summary">
            @if($activeVersion)
                <strong>Versione {{ $versions->count() }} · Attiva</strong>
                <span>Dal {{ $formatDate($activeVersion) }}</span>
                <span>{{ number_format($hours->sum(), 2, ',', '.') }} ore/settimana</span>
            @else
                <strong>Calendario non ancora configurato</strong><span>Inserisci le ore dei sette giorni e salva la prima versione.</span>
            @endif
        </div>
        <form method="POST" action="{{ route('produzione.calendari.update') }}" class="menu-form">
            @csrf @method('PATCH')
            <input type="hidden" name="use_standard_schedule" value="{{ $scope === 'standard' ? 1 : 0 }}">
            @if($machineId)<input type="hidden" name="work_unit_id" value="{{ $machineId }}">@endif
            <input type="hidden" name="active_version" value="{{ $activeVersion }}">
            <div class="schedule-week-grid">
                @foreach($days as $day => $label)
                    <label>{{ $label }}<input type="number" name="hours[{{ $day }}]" aria-label="Ore disponibili {{ $label }}" min="0" max="24" step="0.01" value="{{ old('hours.'.$day, $hours[$day] ?? '') }}" required><span>ore</span></label>
                @endforeach
            </div>
            <label>Note<textarea name="description" rows="2" maxlength="2000">{{ old('description', $description) }}</textarea></label>
            <p>Ogni salvataggio crea una nuova versione subito attiva e archivia la precedente, anche nello stesso giorno.</p>
            <button type="submit" class="primary-action">{{ $activeVersion ? 'Salva nuova versione' : 'Crea calendario' }}</button>
        </form>
        <h2>Storico delle versioni</h2>
        <div class="table-panel"><table class="data-table schedule-history-table"><thead><tr><th>Versione</th><th>Stato</th><th>Attiva dal</th><th>Fino al</th>@foreach($days as $label)<th>{{ mb_substr($label, 0, 3) }}</th>@endforeach<th>Totale ore</th><th>Note</th></tr></thead><tbody>
        @forelse($versions as $start => $week)
            @php($versionHours = $week->pluck('available_hours', 'weekday'))
            <tr><td>{{ $versions->count() - $loop->index }}</td><td>{{ $loop->first ? 'Attiva' : 'Archiviata' }}</td><td>{{ $formatDate($start) }}</td><td>{{ $formatDate($week->first()->valid_to) }}</td>@foreach($days as $day => $label)<td>{{ $versionHours[$day] ?? '—' }}</td>@endforeach<td>{{ number_format($versionHours->sum(), 2, ',', '.') }}</td><td>{{ $week->first()->description }}</td></tr>
        @empty<tr><td colspan="13">Nessuna versione presente.</td></tr>@endforelse
        </tbody></table></div>
    @else
        <p>Seleziona una macchina per creare o modificare il suo calendario specifico e consultarne lo storico.</p>
    @endif
</div>
@endsection
