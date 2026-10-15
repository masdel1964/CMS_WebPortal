{{-- Mostra attività periodiche e relative frequenze. --}}
@extends("layouts.app")

@section("title", "Attività pianificate")

@section("content")
    <div class="page-header">
        <div>
            <h1>Attività pianificate</h1>
            <p>Comandi eseguiti automaticamente dallo scheduler Laravel.</p>
        </div>
        <div class="page-count">{{ $scheduledJobs->count() }} attività</div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create">
        <div class="table-panel jobs-table">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Comando</th>
                        <th>Frequenza</th>
                        <th>Data creazione</th>
                        <th>Ultima esecuzione</th>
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
                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                <form method="POST" action="{{ route($job->route) }}">
                                    @csrf
                                    <button type="submit" class="secondary-action">Esegui ora</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Nessuna attività pianificata.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
