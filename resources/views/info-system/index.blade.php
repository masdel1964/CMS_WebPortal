{{-- Elenca le versioni del runtime e delle dipendenze. --}}
@extends("layouts.app")

@section("title", "Info system")

@section("content")
    <div class="page-header">
        <div>
            <h1>Info system</h1>
            <p>Versioni del framework e delle librerie utilizzate dal portale.</p>
        </div>
        <div class="page-count">{{ $composerPackages->count() + $npmPackages->count() }} librerie</div>
    </div>

    <section class="menu-editor-create">
        <div class="menu-form configuration-form">
            <div><strong>Laravel</strong><p>{{ $laravelVersion }}</p></div>
            <div><strong>PHP</strong><p>{{ $phpVersion }}</p></div>
            <div><strong>Ambiente</strong><p>{{ app()->environment() }}</p></div>
        </div>
    </section>

    <section class="menu-editor-create">
        <div class="menu-section-heading">
            <div><h2>Librerie Composer</h2><p>Dipendenze PHP installate sul sistema.</p></div>
            <div class="page-count">{{ $composerPackages->count() }}</div>
        </div>
        <div class="table-panel">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead><tr><th>Libreria</th><th>Versione</th></tr></thead>
                <tbody>
                    @forelse ($composerPackages as $package)
                        <tr><td><strong>{{ $package["name"] }}</strong></td><td>{{ $package["version"] }}</td></tr>
                    @empty
                        <tr><td colspan="2">Nessuna libreria Composer rilevata.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="menu-editor-create">
        <div class="menu-section-heading">
            <div><h2>Librerie npm</h2><p>Dipendenze JavaScript registrate nel file di lock.</p></div>
            <div class="page-count">{{ $npmPackages->count() }}</div>
        </div>
        <div class="table-panel">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead><tr><th>Libreria</th><th>Versione</th><th>Ambito</th></tr></thead>
                <tbody>
                    @forelse ($npmPackages as $package)
                        <tr>
                            <td><strong>{{ $package["name"] }}</strong></td>
                            <td>{{ $package["version"] }}</td>
                            <td>{{ $package["development"] ? "Sviluppo" : "Produzione" }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Nessuna libreria npm rilevata.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
