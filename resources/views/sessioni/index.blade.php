{{-- Elenca le sessioni e permette di terminare quelle selezionate. --}}
@extends("layouts.app")

@section("title", "Sessioni")

@section("content")
    <div class="page-header">
        <div>
            <h1>Sessioni</h1>
            <p>Sessioni associate agli utenti del portale e gestione della chiusura.</p>
        </div>
        <div class="page-count">
            {{ $sessions->total() }} sessioni
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create sessions-filter-panel">
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="GET" action="{{ route("sessioni.index") }}" class="menu-form sessions-per-page-form">
            <label>
                <span>Record per pagina</span>
                <select name="per_page" onchange="this.form.submit()">
                    @foreach ([15, 30, 50, 100] as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        </form>
    </section>

    <div class="table-panel">
        {{-- Presenta i record disponibili con le azioni consentite. --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th>Utente</th>
                    @foreach ($columns as $column)
                        <th>{{ str_replace("_", " ", $column) }}</th>
                    @endforeach
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $session)
                    <tr>
                        <td class="field-value">
                            <div class="field-content">
                                <strong>{{ $session->user_name ?: "Utente" }}</strong><br>
                                <span>{{ $session->user_email ?? "-" }}</span>

                                @if ($session->id === $currentSessionId)
                                    <br><span class="status-badge status-ok">Sessione corrente</span>
                                @endif
                            </div>
                        </td>
                        @foreach ($columns as $column)
                            @php
                                $value = $session->{$column};
                            @endphp
                            <td class="field-value">
                                <div class="field-content">
                                @if ($column === "last_activity" && filled($value))
                                    {{ \Illuminate\Support\Carbon::createFromTimestamp($value, config("app.timezone"))->format("d/m/Y H:i") }}
                                @elseif (blank($value))
                                    -
                                @else
                                    {{ $value }}
                                @endif
                                </div>
                            </td>
                        @endforeach
                        <td>
                            <div class="table-actions">
                                @if ($session->id === $currentSessionId)
                                    <span class="locked-privilege">Attiva</span>
                                @else
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("sessioni.destroy", $session->id) }}" onsubmit="return confirm('Chiudere questa sessione?')">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="danger-action">Chiudi</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 2 }}" class="empty-state">Nessuna sessione associata a un utente.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @php
        $currentPage = $sessions->currentPage();
        $lastPage = $sessions->lastPage();
        $startPage = max(1, $currentPage - 2);
        $endPage = min($lastPage, $currentPage + 2);
    @endphp
    <nav class="pagination-panel log-pagination" aria-label="Paginazione sessioni">
        <div class="pagination-summary">
            @if ($sessions->total() > 0)
                Sessioni {{ $sessions->firstItem() }}-{{ $sessions->lastItem() }} di {{ $sessions->total() }}
            @else
                0 sessioni
            @endif
        </div>
        <div class="pagination-controls">
            @if ($sessions->onFirstPage())
                <span class="pagination-button disabled">Precedente</span>
            @else
                <a class="pagination-button" href="{{ $sessions->previousPageUrl() }}" rel="prev">Precedente</a>
            @endif

            @if ($startPage > 1)
                <a class="pagination-button page-number" href="{{ $sessions->url(1) }}">1</a>
                @if ($startPage > 2)
                    <span class="pagination-gap">...</span>
                @endif
            @endif

            @for ($page = $startPage; $page <= $endPage; $page++)
                @if ($page === $currentPage)
                    <span class="pagination-button page-number active" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pagination-button page-number" href="{{ $sessions->url($page) }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($endPage < $lastPage)
                @if ($endPage < $lastPage - 1)
                    <span class="pagination-gap">...</span>
                @endif
                <a class="pagination-button page-number" href="{{ $sessions->url($lastPage) }}">{{ $lastPage }}</a>
            @endif

            @if ($sessions->hasMorePages())
                <a class="pagination-button" href="{{ $sessions->nextPageUrl() }}" rel="next">Successivo</a>
            @else
                <span class="pagination-button disabled">Successivo</span>
            @endif
        </div>
    </nav>
@endsection
