{{-- Gestisce indirizzi, coordinate e sede principale. --}}
@extends("layouts.app")

@section("title", "Stabilimenti")

@section("content")
<div class="users-page">
    <div class="page-header">
        <div>
            <h1>Stabilimenti</h1>
            <p>Gestione delle sedi aziendali e delle coordinate utilizzate dal widget meteo.</p>
        </div>
        <div class="page-count">{{ $sites->count() }} stabilimenti</div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create">
        <h2>Nuovo stabilimento</h2>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("stabilimenti.store") }}" class="menu-form menu-form-grid">
            @csrf
            <label>Nome<input type="text" name="name" value="{{ old("name") }}" placeholder="Es. Stabilimento Milano" required></label>
            <label>Via<input type="text" name="street" value="{{ old("street") }}" placeholder="Via e numero civico" required></label>
            <label>Comune<input type="text" name="city" value="{{ old("city") }}" required></label>
            <label>CAP<input type="text" name="postal_code" value="{{ old("postal_code") }}" inputmode="numeric" required></label>
            <label>Provincia<input type="text" name="province" value="{{ old("province") }}" placeholder="Es. Roma o RM" required></label>
            <label>Latitudine<input name="latitude" value="{{ old("latitude") }}" type="text" inputmode="decimal" placeholder="Es. 41.9028" required></label>
            <label>Longitudine<input name="longitude" value="{{ old("longitude") }}" type="text" inputmode="decimal" placeholder="Es. 12.4964" required></label>
            <label class="check-field"><input type="checkbox" name="is_headquarters" value="1" @checked(old("is_headquarters"))><span>Imposta come head quarter</span></label>
            <button type="submit" class="primary-action">Crea stabilimento</button>
        </form>
    </section>

    <div class="table-panel">
        {{-- Presenta i record disponibili con le azioni consentite. --}}
        <table class="data-table">
            <thead><tr><th>Nome</th><th>Via</th><th>Comune</th><th>CAP</th><th>Provincia</th><th>Latitudine</th><th>Longitudine</th><th>HQ</th><th>Utenti</th><th>Azioni</th></tr></thead>
            <tbody>
            @foreach ($sites as $site)
                <tr>
                    <td><form id="site-form-{{ $site->id }}" method="POST" action="{{ route("stabilimenti.update", $site) }}">@csrf @method("PATCH")<input name="name" value="{{ $site->name }}" required></form></td>
                    <td><input form="site-form-{{ $site->id }}" name="street" value="{{ $site->street }}" required></td>
                    <td><input form="site-form-{{ $site->id }}" name="city" value="{{ $site->city }}" required></td>
                    <td><input form="site-form-{{ $site->id }}" name="postal_code" value="{{ $site->postal_code }}" required></td>
                    <td><input form="site-form-{{ $site->id }}" name="province" value="{{ $site->province }}" required></td>
                    <td><input form="site-form-{{ $site->id }}" name="latitude" value="{{ $site->latitude }}" type="number" step="any" min="-90" max="90" required></td>
                    <td><input form="site-form-{{ $site->id }}" name="longitude" value="{{ $site->longitude }}" type="number" step="any" min="-180" max="180" required></td>
                    <td><input form="site-form-{{ $site->id }}" type="checkbox" name="is_headquarters" value="1" @checked($site->is_headquarters) aria-label="Head quarter"></td>
                    <td>{{ $site->users_count }}</td>
                    <td><div class="table-actions">
                        <button form="site-form-{{ $site->id }}" class="secondary-action compact-table-action" type="submit" title="Salva">S</button>
                        @unless ($site->is_headquarters)
                            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                            <form method="POST" action="{{ route("stabilimenti.destroy", $site) }}" onsubmit="return confirm('Eliminare questo stabilimento?')">@csrf @method("DELETE")<button class="danger-action compact-table-action" type="submit" title="Elimina">E</button></form>
                        @endunless
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
