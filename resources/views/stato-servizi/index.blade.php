{{-- Riepiloga lo stato dei servizi applicativi e del database. --}}
@extends("layouts.app")

@section("title", "Stato servizi")

@section("content")
    <div class="page-header">
        <div>
            <h1>Stato servizi</h1>
            <p>Verifica dei componenti utilizzati dal portale.</p>
        </div>
        <div class="page-count">{{ $services->where("level", "ok")->count() }} / {{ $services->count() }} operativi</div>
    </div>

    <section class="menu-editor-create">
        <div class="table-panel">
            {{-- Presenta i record disponibili con le azioni consentite. --}}
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Servizio</th>
                        <th>Stato</th>
                        <th>Dettaglio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        <tr>
                            <td><strong>{{ $service["name"] }}</strong></td>
                            <td>
                                <span class="service-status service-status-{{ $service["level"] }}">
                                    {{ $service["status"] }}
                                </span>
                            </td>
                            <td class="field-value"><div class="field-content">{{ $service["detail"] }}</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
