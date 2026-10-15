{{-- Gestisce endpoint, credenziali, sedi e polling delle macchine. --}}
@extends("layouts.app")
@section("title", "Configurazione macchine")
@section("content")
    <div class="page-header">
        <div><h1>Configurazione macchine</h1><p>Gestione delle macchine monitorate dal servizio OPC UA.</p></div>
        <div class="page-count">{{ count($machines) }} macchine</div>
    </div>
    @if (session("status")) <div class="notice notice-ok">{{ session("status") }}</div> @endif
    @if ($errors->any()) <div class="notice notice-error">{{ $errors->first() }}</div> @endif
    <section class="menu-editor-create machine-polling-panel">
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("machine-configuration.polling") }}" class="menu-form machine-polling-form">
            @csrf @method("PATCH")
            <label>Intervallo polling (minuti)<input type="text" name="polling_minutes" value="{{ old("polling_minutes", $pollingMinutes) }}" inputmode="numeric" pattern="[0-9]{1,4}" maxlength="4" required></label>
            <button type="submit" class="primary-action">Salva intervallo</button>
        </form>
    </section>
    <section class="menu-editor-create">
        <div class="menu-section-heading"><div><h2>Aggiungi macchina</h2><p>I campi nome, IP e porta sono obbligatori.</p></div></div>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("machine-configuration.store") }}" class="menu-form machine-config-form">
            @csrf
            @include("machine-configuration.partials.fields", ["machine" => [], "prefix" => "new"])
            <button type="submit" class="primary-action">Aggiungi</button>
        </form>
    </section>
    <div class="machine-config-list">
        @forelse ($machines as $index => $machine)
            <section class="menu-editor-create machine-config-card">
                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form id="machine-form-{{ $index }}" method="POST" action="{{ route("machine-configuration.update", $index) }}" class="menu-form machine-config-form">
                    @csrf @method("PUT")
                    @include("machine-configuration.partials.fields", ["machine" => $machine, "prefix" => "machine-".$index])
                </form>
                <div class="machine-config-actions">
                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                    <form method="POST" action="{{ route("machine-configuration.destroy", $index) }}" onsubmit="return confirm(&quot;Eliminare questa macchina?&quot;)">@csrf @method("DELETE") <button type="submit" class="danger-action">Elimina</button></form>
                    <button type="submit" form="machine-form-{{ $index }}" class="primary-action">Salva</button>
                </div>
            </section>
        @empty <div class="empty-state">Nessuna macchina configurata.</div> @endforelse
    </div>
@endsection
