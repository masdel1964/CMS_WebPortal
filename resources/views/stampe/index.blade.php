{{-- Gestisce richieste, stato e download delle stampe PDF. --}}
@extends("layouts.app")

@section("title", "Stampe")

@section("content")
    <div class="page-header">
        <div>
            <h1>Stampe</h1>
            <p>Coda di generazione PDF e tracciamento delle richieste.</p>
        </div>
        <div class="page-count">{{ $printJobs->total() }} richieste</div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create print-create-panel">
        <div class="menu-section-heading">
            <div>
                <h2>Nuova stampa di prova</h2>
                <p>Genera un PDF dimostrativo tramite la coda Laravel.</p>
            </div>
        </div>

        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("stampe.store") }}" class="menu-form print-request-form">
            @csrf
            <label>
                Titolo
                <input type="text" name="title" value="{{ old("title", "Stampa di prova ".now()->format("d/m/Y H:i")) }}" maxlength="255" required>
            </label>
            <label>
                Contenuto
                <textarea name="content" rows="1" maxlength="2000" required>{{ old("content", "Documento PDF generato dalla coda stampe.") }}</textarea>
            </label>
            <button type="submit" class="primary-action">Accoda stampa</button>
        </form>
    </section>

    <section class="menu-editor-create">
        <div class="log-actions">
            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
            <form method="POST" action="{{ route("stampe.process") }}">
                @csrf
                <button type="submit" class="secondary-action">Elabora coda ora</button>
            </form>
            @if ($printJobs->total() > 0)
                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method="POST" action="{{ route("stampe.flush") }}" onsubmit="return confirm(&quot;Eliminare tutte le stampe e i PDF generati?&quot;)">
                    @csrf
                    @method("DELETE")
                    <button type="submit" class="danger-action">Elimina tutte</button>
                </form>
            @endif
        </div>

        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="GET" action="{{ route("stampe.index") }}" class="menu-form menu-form-grid">
            <label>
                Stato
                <select name="status">
                    <option value="">Tutti</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(request("status") === $status)>{{ \App\Models\PrintJob::make(["status" => $status])->statusLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Tipo
                <select name="type">
                    <option value="">Tutti</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(request("type") === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Utente
                <input type="text" name="user" value="{{ request("user") }}" placeholder="Nome o email">
            </label>
            <label class="wide-field">
                Ricerca
                <input type="text" name="q" value="{{ request("q") }}" placeholder="Titolo, tipo, percorso file o ID">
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
            <a class="secondary-action" href="{{ route("stampe.index") }}">Reset</a>
        </form>
    </section>

    <div class="table-panel">
        {{-- Presenta i record disponibili con le azioni consentite. --}}
        <table class="data-table prints-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Stampa</th>
                    <th>Utente</th>
                    <th>Stato</th>
                    <th>Esecuzione</th>
                    <th>Download</th>
                    <th>File</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($printJobs as $printJob)
                    <tr>
                        <td>{{ $printJob->created_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s") ?? "-" }}</td>
                        <td class="field-value"><div class="field-content"><strong>{{ $printJob->title }}</strong><br><span>{{ $printJob->type }} / ID {{ $printJob->id }}</span></div></td>
                        <td><strong>{{ $printJob->user?->name ?? "-" }}</strong><br><span>{{ $printJob->user?->email ?? "-" }}</span></td>
                        <td>
                            <span class="status-badge status-{{ $printJob->status }}">{{ $printJob->statusLabel() }}</span>
                            @if ($printJob->error_message)
                                <details class="log-details"><summary>Errore</summary><pre>{{ $printJob->error_message }}</pre></details>
                            @endif
                        </td>
                        <td><strong>Inizio</strong> {{ $printJob->started_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s") ?? "-" }}<br><span><strong>Fine</strong> {{ $printJob->finished_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s") ?? "-" }}</span></td>
                        <td>{{ $printJob->download_count }}<br><span class="user-agent">{{ $printJob->downloaded_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s") ?? "-" }}</span></td>
                        <td class="field-value"><div class="field-content user-agent">{{ $printJob->file_path ?? "-" }}</div></td>
                        <td>
                            <div class="table-actions">
                                @if ($printJob->isReady())
                                    <a href="{{ route("stampe.view", $printJob) }}" class="print-action print-action-view" target="_blank" rel="noopener" title="Visualizza" aria-label="Visualizza PDF">V</a>
                                    <a href="{{ route("stampe.download", $printJob) }}" class="print-action print-action-download" title="Scarica" aria-label="Scarica PDF">S</a>
                                @endif
                                @if (in_array($printJob->status, [\App\Models\PrintJob::STATUS_FAILED, \App\Models\PrintJob::STATUS_CANCELLED], true))
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("stampe.retry", $printJob) }}">@csrf<button type="submit" class="secondary-action">Rigenera</button></form>
                                @endif
                                @if (in_array($printJob->status, [\App\Models\PrintJob::STATUS_PROCESSING], true))
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("stampe.cancel", $printJob) }}" onsubmit="return confirm(&quot;Annullare questa stampa?&quot;)">@csrf @method("PATCH")<button type="submit" class="danger-action">Annulla</button></form>
                                @endif
                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                <form method="POST" action="{{ route("stampe.destroy", $printJob) }}" onsubmit="return confirm(&quot;Eliminare questa stampa e il PDF collegato?&quot;)">@csrf @method("DELETE")<button type="submit" class="print-action print-action-delete" title="Elimina" aria-label="Elimina stampa">E</button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">Nessuna stampa richiesta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($printJobs->hasPages())
        @php
            $currentPage = $printJobs->currentPage();
            $lastPage = $printJobs->lastPage();
            $startPage = max(1, $currentPage - 2);
            $endPage = min($lastPage, $currentPage + 2);
        @endphp
        <nav class="pagination-panel log-pagination" aria-label="Paginazione stampe">
            <div class="pagination-summary">Record {{ $printJobs->firstItem() }}-{{ $printJobs->lastItem() }} di {{ $printJobs->total() }}</div>
            <div class="pagination-controls">
                @if ($printJobs->onFirstPage())<span class="pagination-button disabled">Precedente</span>@else<a class="pagination-button" href="{{ $printJobs->previousPageUrl() }}" rel="prev">Precedente</a>@endif
                @if ($startPage > 1)<a class="pagination-button page-number" href="{{ $printJobs->url(1) }}">1</a>@if ($startPage > 2)<span class="pagination-gap">...</span>@endif @endif
                @for ($page = $startPage; $page <= $endPage; $page++) @if ($page === $currentPage)<span class="pagination-button page-number active" aria-current="page">{{ $page }}</span>@else<a class="pagination-button page-number" href="{{ $printJobs->url($page) }}">{{ $page }}</a>@endif @endfor
                @if ($endPage < $lastPage) @if ($endPage < $lastPage - 1)<span class="pagination-gap">...</span>@endif <a class="pagination-button page-number" href="{{ $printJobs->url($lastPage) }}">{{ $lastPage }}</a>@endif
                @if ($printJobs->hasMorePages())<a class="pagination-button" href="{{ $printJobs->nextPageUrl() }}" rel="next">Successivo</a>@else<span class="pagination-button disabled">Successivo</span>@endif
            </div>
        </nav>
    @endif
@endsection