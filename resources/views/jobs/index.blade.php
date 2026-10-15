{{-- Controlla code, job falliti e comandi delle attività pianificate. --}}
@extends("layouts.app")

@section("title", "Job di sistema")

@section("content")
    <div class="page-header">
        <div>
            <h1>Job di sistema</h1>
            <p>Monitoraggio e gestione delle code Laravel.</p>
        </div>
        <div class="page-count">
            {{ $pendingJobs->count() }} in coda / {{ $failedJobs->count() }} falliti / {{ $scheduledJobs->count() }} schedulati
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create jobs-summary-panel">
        <div class="jobs-summary-grid">
            <div>
                <strong>{{ $pendingJobs->count() }}</strong>
                <span>Job in coda</span>
            </div>
            <div>
                <strong>{{ $failedJobs->count() }}</strong>
                <span>Job falliti</span>
            </div>
            <div>
                <strong>{{ $batches->count() }}</strong>
                <span>Batch registrati</span>
            </div>
            <div>
                <strong>{{ $scheduledJobs->count() }}</strong>
                <span>Job schedulati</span>
            </div>
        </div>
    </section>

    <section class="menu-editor-create" id="attivita-pianificate">
        <div class="menu-section-heading">
            <div>
                <h2>Job schedulati</h2>
                <p>Comandi eseguiti automaticamente dallo scheduler Laravel.</p>
            </div>
        </div>

        <div class="table-panel jobs-table">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Comando</th>
                        <th>Frequenza</th>
                        <th>Data creazione</th>
                        <th>Ultima data</th>
                        <th>Descrizione</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($scheduledJobs as $job)
                        <tr>
                            <td>{{ $job->name }}</td>
                            <td><code>{{ $job->command }}</code></td>
                            <td>
                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                <form method="POST" action="{{ route($job->frequency_route) }}" class="menu-form scheduled-frequency-form">
                                    @csrf

                                    @method("PATCH")
                                    <label>
                                        {{ $job->interval_label }}
                                        <input type="text" name="{{ $job->interval_field }}" value="{{ old($job->interval_field, $job->interval_value) }}" inputmode="numeric" pattern="[0-9]+" min="{{ $job->interval_min }}" max="{{ $job->interval_max }}" required>
                                    </label>
                                    <button type="submit" class="secondary-action">Salva</button>
                                </form>
                            </td>
                            <td>{{ $job->created_at ? \Illuminate\Support\Carbon::parse($job->created_at)->timezone(config("app.timezone"))->format("d/m/Y H:i") : "-" }}</td>
                            <td>{{ $job->last_run_at ? \Illuminate\Support\Carbon::createFromTimestamp($job->last_run_at, config("app.timezone"))->format("d/m/Y H:i") : "-" }}</td>
                            <td class="field-value"><div class="field-content">{{ $job->description }}</div></td>
                            <td>
                                <div class="table-actions">
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route($job->route) }}">
                                        @csrf
                                        <button type="submit" class="secondary-action">Esegui ora</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">Nessun job schedulato.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="menu-editor-create">
        <div class="menu-section-heading">
            <div>
                <h2>Job in coda</h2>
                <p>Job non ancora completati o in attesa di essere processati.</p>
            </div>
        </div>

        <div class="table-panel jobs-table">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Coda</th>
                        <th>Tentativi</th>
                        <th>Disponibile</th>
                        <th>Creato</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendingJobs as $job)
                        <tr>
                            <td>{{ $job->id }}</td>
                            <td class="field-value"><div class="field-content">{{ $job->display_name }}</div></td>
                            <td>{{ $job->queue }}</td>
                            <td>{{ $job->attempts }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($job->available_at, config("app.timezone"))->format("d/m/Y H:i") }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($job->created_at, config("app.timezone"))->format("d/m/Y H:i") }}</td>
                            <td>
                                <div class="table-actions">
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("jobs.destroy", $job->id) }}" onsubmit="return confirm('Eliminare questo job dalla coda?')">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="danger-action">Elimina</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">Nessun job in coda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="menu-editor-create">
        <div class="menu-section-heading">
            <div>
                <h2>Job falliti</h2>
                <p>Job terminati con errore e disponibili per un nuovo tentativo.</p>
            </div>
            @if ($failedJobs->isNotEmpty())
                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method="POST" action="{{ route("jobs.failed.flush") }}" onsubmit="return confirm('Eliminare tutti i job falliti?')">
                    @csrf
                    @method("DELETE")
                    <button type="submit" class="danger-action">Svuota falliti</button>
                </form>
            @endif
        </div>

        <div class="table-panel jobs-table">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Coda</th>
                        <th>Connessione</th>
                        <th>Fallito</th>
                        <th>Errore</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($failedJobs as $job)
                        <tr>
                            <td>{{ $job->id }}</td>
                            <td class="field-value"><div class="field-content">{{ $job->display_name }}</div></td>
                            <td>{{ $job->queue }}</td>
                            <td>{{ $job->connection }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($job->failed_at)->timezone(config("app.timezone"))->format("d/m/Y H:i") }}</td>
                            <td class="field-value"><div class="field-content user-agent">{{ \Illuminate\Support\Str::limit($job->exception, 180) }}</div></td>
                            <td>
                                <div class="table-actions">
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("jobs.failed.retry", $job->uuid) }}">
                                        @csrf
                                        <button type="submit" class="secondary-action">Riprova</button>
                                    </form>
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("jobs.failed.destroy", $job->uuid) }}" onsubmit="return confirm('Eliminare questo job fallito?')">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="danger-action">Elimina</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">Nessun job fallito.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="menu-editor-create">
        <h2>Batch</h2>
        <div class="table-panel jobs-table">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Totali</th>
                        <th>In attesa</th>
                        <th>Falliti</th>
                        <th>Creato</th>
                        <th>Terminato</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td class="field-value"><div class="field-content">{{ $batch->id }}</div></td>
                            <td>{{ $batch->name }}</td>
                            <td>{{ $batch->total_jobs }}</td>
                            <td>{{ $batch->pending_jobs }}</td>
                            <td>{{ $batch->failed_jobs }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($batch->created_at, config("app.timezone"))->format("d/m/Y H:i") }}</td>
                            <td>{{ $batch->finished_at ? \Illuminate\Support\Carbon::createFromTimestamp($batch->finished_at, config("app.timezone"))->format("d/m/Y H:i") : "-" }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-state">Nessun batch registrato.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
