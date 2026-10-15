{{-- Consulta ed esporta gli eventi applicativi filtrati. --}}
@extends("layouts.app")

@section("title", "Log di sistema")

@section("content")
    <div class="page-header">
        <div>
            <h1>Log di sistema</h1>
            <p>Attivita registrate: login, logout, creazione, aggiornamento e cancellazione dei record.</p>
        </div>
        <div class="page-count">{{ $logs->total() }} eventi</div>
    </div>

    <section class="menu-editor-create">
        <div class="log-actions">
            <a class="secondary-action" href="{{ route("log-sistema.export", request()->query()) }}">Esporta CSV</a>
            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
            <form method="POST" action="{{ route("log-sistema.clear") }}" onsubmit="return confirm('Eliminare tutti i log di sistema? L operazione non puo essere annullata.')">
                @csrf
                @method("DELETE")
                <button type="submit" class="danger-action">Pulisci log</button>
            </form>
        </div>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="GET" action="{{ route("log-sistema.index") }}" class="menu-form menu-form-grid">
            <label>
                Evento
                <select name="event">
                    <option value="">Tutti</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @selected(request("event") === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Tabella
                <select name="table_name">
                    <option value="">Tutte</option>
                    @foreach ($tables as $table)
                        <option value="{{ $table }}" @selected(request("table_name") === $table)>{{ $table }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Utente
                <input type="text" name="user" value="{{ request("user") }}" placeholder="Nome o email">
            </label>
            <label>
                Area / voce
                <input type="text" name="menu" value="{{ request("menu") }}" placeholder="Area o voce menu">
            </label>
            <label class="wide-field">
                Ricerca
                <input type="text" name="q" value="{{ request("q") }}" placeholder="Descrizione, azione o ID record">
            </label>
            <label>
                Record per pagina
                <select name="per_page">
                    @foreach ([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) request("per_page", 10) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="primary-action">Filtra</button>
            <button type="button" class="secondary-action" onclick="window.location.href='{{ route("log-sistema.index") }}'">Reset</button>
        </form>
    </section>

    <div class="table-panel">
        {{-- Presenta i record disponibili con le azioni consentite. --}}
        <table class="data-table system-log-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Evento</th>
                    <th>Utente</th>
                    <th>Area / voce</th>
                    <th>Tabella</th>
                    <th>Record</th>
                    <th>Descrizione</th>
                    <th>Origine</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s") ?? "-" }}</td>
                        <td><span class="status-badge status-wait">{{ $log->event }}</span><br><span class="user-agent">{{ $log->action }}</span></td>
                        <td>
                            <strong>{{ $log->user_name ?? "Sistema" }}</strong><br>
                            <span>{{ $log->user_email ?? "-" }}</span>
                        </td>
                        <td>
                            <strong>{{ $log->menu_area ?? "-" }}</strong><br>
                            <span>{{ $log->menu_item ?? "-" }}</span>
                        </td>
                        <td>{{ $log->table_name ?? "-" }}</td>
                        <td>{{ $log->record_id ?? "-" }}</td>
                        <td>
                            <span class="field-content">{{ $log->description }}</span>
                            @if (! empty($log->properties))
                                <details class="log-details">
                                    <summary>Dettagli</summary>
                                    <pre>{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </details>
                            @endif
                        </td>
                        <td>
                            {{ $log->ip_address ?? "-" }}<br>
                            <span class="user-agent">{{ $log->user_agent ?? "-" }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-state">Nessuna attivita registrata.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        @php
            $currentPage = $logs->currentPage();
            $lastPage = $logs->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp
        <nav class="pagination-panel log-pagination" aria-label="Paginazione log di sistema">
            <div class="pagination-summary">
                Record {{ $logs->firstItem() }}-{{ $logs->lastItem() }} di {{ $logs->total() }}
            </div>
            <div class="pagination-controls">
                @if ($logs->onFirstPage())
                    <span class="pagination-button disabled">Precedente</span>
                @else
                    <a class="pagination-button" href="{{ $logs->previousPageUrl() }}" rel="prev">Precedente</a>
                @endif

                @if ($startPage > 1)
                    <a class="pagination-button page-number" href="{{ $logs->url(1) }}">1</a>
                    @if ($startPage > 2)
                        <span class="pagination-gap">...</span>
                    @endif
                @endif

                @for ($page = $startPage; $page <= $endPage; $page++)
                    @if ($page === $currentPage)
                        <span class="pagination-button page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-button page-number" href="{{ $logs->url($page) }}">{{ $page }}</a>
                    @endif
                @endfor

                @if ($endPage < $lastPage)
                    @if ($endPage < $lastPage - 1)
                        <span class="pagination-gap">...</span>
                    @endif
                    <a class="pagination-button page-number" href="{{ $logs->url($lastPage) }}">{{ $lastPage }}</a>
                @endif

                @if ($logs->hasMorePages())
                    <a class="pagination-button" href="{{ $logs->nextPageUrl() }}" rel="next">Successivo</a>
                @else
                    <span class="pagination-button disabled">Successivo</span>
                @endif
            </div>
        </nav>
    @endif
@endsection
