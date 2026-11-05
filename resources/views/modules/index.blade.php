@extends('layouts.app')
@section('title', 'Moduli')
@section('content')
<div class="page-header"><div><h1>Moduli</h1><p>Supervisor · Base {{ config('modules.base_version') }}</p></div></div>
@foreach($packageErrors as $code => $message)<div class="notice notice-error">Pacchetto {{ $code }} non valido: {{ $message }}</div>@endforeach
@if(session('status'))<div class="notice notice-ok">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice notice-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<p>I pacchetti locali si installano e aggiornano separatamente. Disabilitare un modulo conserva i suoi dati e blocca le pagine gestionali. Gli aggiornamenti creano prima un backup del database.</p>
<div class="table-panel"><table class="data-table"><thead><tr><th>Modulo</th><th>Versione installata</th><th>Pacchetto disponibile</th><th>Base minima</th><th>Stato</th><th>Abilitato</th><th>Azioni</th></tr></thead><tbody>
@if(!$packages && $modules->isEmpty())<tr><td colspan="7">Nessun modulo aggiuntivo disponibile.</td></tr>@endif
@foreach($packages as $code => $package)
@php($module = $modules->get($code))
<tr><td><strong>{{ $package['name'] }}</strong><br>{{ $package['description'] ?? '' }}</td><td>{{ $module?->version ?? '—' }}</td><td>{{ $package['version'] }}</td><td>{{ $package['required_base_version'] }}</td><td>{{ $module?->status ?? 'available' }}</td><td>{{ $module?->is_active ? 'Sì' : 'No' }}</td><td><div class="table-actions">
@if(!$module?->version)@php($actions = ['install' => 'Installa'])
@else
@php($actions = ['check' => 'Verifica', ($module->is_active ? 'disable' : 'enable') => ($module->is_active ? 'Disabilita' : 'Abilita')])
@if(version_compare($package['version'], $module->version, '>'))@php($actions['update'] = 'Aggiorna')@endif
@endif
@foreach($actions as $operation => $label)<form method="POST" action="{{ route('modules.action', $code) }}">@csrf<input type="hidden" name="operation" value="{{ $operation }}"><button type="submit" class="secondary-action">{{ $label }}</button></form>@endforeach
</div></td></tr>
@endforeach
@foreach($modules->except(array_keys($packages)) as $module)<tr><td>{{ $module->name }}</td><td>{{ $module->version }}</td><td>Pacchetto locale assente</td><td>{{ $module->required_base_version }}</td><td>{{ $module->status }}</td><td>{{ $module->is_active ? 'Sì' : 'No' }}</td><td>Ripristinare il pacchetto prima di operare.</td></tr>@endforeach
</tbody></table></div>
<h2>Storico delle operazioni</h2>
<div class="table-panel"><table class="data-table"><thead><tr><th>Modulo</th><th>Operazione</th><th>Da versione</th><th>A versione</th><th>Esito</th><th>Data</th><th>Dettaglio</th></tr></thead><tbody>
@forelse($operations as $operation)<tr><td>{{ $operation->module_name }}</td><td>{{ $operation->operation }}</td><td>{{ $operation->from_version ?? '—' }}</td><td>{{ $operation->to_version ?? '—' }}</td><td>{{ $operation->status }}</td><td>{{ $operation->started_at }}</td><td>{{ $operation->message }}</td></tr>@empty<tr><td colspan="7">Nessuna operazione registrata.</td></tr>@endforelse
</tbody></table></div>{{ $operations->links() }}
@endsection
