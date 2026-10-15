{{-- Riepiloga dimensioni e record delle tabelle applicative. --}}
@extends("layouts.app")

@section("title", "Tabelle di sistema")

@section("content")
    <div class="page-header">
        <div>
            <h1>Tabelle di sistema</h1>
            <p>Elenco delle tabelle utilizzate dal database principale del portale.</p>
        </div>
        <div class="page-count">{{ $systemTables->count() }} tabelle</div>
    </div>

    <section class="menu-editor-create">
        <div class="menu-section-heading">
            <div>
                <h2>Schema {{ $databaseName }}</h2>
                <p>La pagina mostra esclusivamente metadati e conteggi, senza visualizzare il contenuto dei record.</p>
            </div>
        </div>

        <div class="table-panel">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tabella</th>
                        <th>Schema</th>
                        <th>Colonne</th>
                        <th>Record</th>
                        <th>Descrizione</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($systemTables as $table)
                        <tr>
                            <td><code>{{ $table["name"] }}</code></td>
                            <td>{{ $table["schema"] }}</td>
                            <td>{{ $table["columns"] }}</td>
                            <td>{{ number_format($table["records"], 0, ",", ".") }}</td>
                            <td class="field-value"><div class="field-content">{{ $table["description"] }}</div></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">Nessuna tabella disponibile.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
