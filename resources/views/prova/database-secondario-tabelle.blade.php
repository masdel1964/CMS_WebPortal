{{-- Mostra le tabelle del database di scambio e gli eventuali errori di connessione. --}}
@extends("layouts.app")

@section("title", "Tabelle database secondario")

@section("content")
    <div class="page-header">
        <div>
            <h1>Tabelle database secondario</h1>
            <p>Elenco delle tabelle e viste rilevate nella connessione di scambio configurata.</p>
        </div>
        <div class="page-count">
            {{ $tables->count() }} oggetti
        </div>
    </div>

    @if (! ($exchangeDatabase["enabled"] ?? false))
        <div class="notice notice-error">
            Database di scambio non abilitato. Attivalo in Configurazione prima di consultare le tabelle.
        </div>
    @elseif ($connectionError)
        <div class="notice notice-error">
            Collegamento al database di scambio non riuscito: {{ $connectionError }}
        </div>
    @else
        <section class="menu-editor-create exchange-summary-panel">
            <div class="exchange-summary-grid">
                <div>
                    <span>Tipo</span>
                    <strong>{{ $exchangeDatabase["driver"] ?? "-" }}</strong>
                </div>
                <div>
                    <span>Host / percorso</span>
                    <strong>{{ $exchangeDatabase["host"] ?: "-" }}</strong>
                </div>
                <div>
                    <span>Database</span>
                    <strong>{{ $exchangeDatabase["database"] ?: "-" }}</strong>
                </div>
                <div>
                    <span>Porta</span>
                    <strong>{{ $exchangeDatabase["port"] ?: "-" }}</strong>
                </div>
            </div>
        </section>

        <div class="table-panel exchange-tables-panel">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Schema</th>
                        <th>Nome tabella</th>
                        <th>Tipo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tables as $table)
                        <tr>
                            <td class="field-value"><div class="field-content">{{ $table->schema_name ?: "-" }}</div></td>
                            <td class="field-value"><div class="field-content"><strong>{{ $table->table_name }}</strong></div></td>
                            <td>{{ str_replace("BASE TABLE", "TABLE", $table->table_type ?? "-") }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty-state">Nessuna tabella rilevata nel database secondario.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
