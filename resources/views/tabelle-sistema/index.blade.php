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

    <p>Database <strong>{{ $databaseName }}</strong> · Metadati e conteggi, senza visualizzare il contenuto dei record.</p>

    @foreach ($tableGroups as $group)
    <section class="menu-editor-create">
        <div class="menu-section-heading">
            <div>
                <h2>{{ $group["title"] }}</h2>
                <p>{{ $group["description"] }}</p>
            </div>
            <div class="page-count">{{ $group["tables"]->count() }} tabelle</div>
        </div>
        @include("tabelle-sistema.table", ["tables" => $group["tables"]])
    </section>
    @endforeach
@endsection
