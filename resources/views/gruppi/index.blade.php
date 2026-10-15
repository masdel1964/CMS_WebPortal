{{-- Gestisce i gruppi di autorizzazione. --}}
@extends("layouts.app")

@section("title", "Gruppi")

@section("content")
    <div class="page-header">
        <div>
            <h1>Gruppi</h1>
            <p>Gestione dei gruppi utenti utilizzabili per abilitare i menu orizzontali.</p>
        </div>
        <div class="page-count">
            {{ $groups->count() }} gruppi
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create">
        <h2>Nuovo gruppo utenti</h2>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("gruppi.store") }}" class="menu-form menu-form-grid group-create-form">
            @csrf
            <label>
                <span>Nome</span>
                <input type="text" name="name" required>
            </label>
            <label>
                <span>Chiave</span>
                <input type="text" name="key" placeholder="generata automaticamente">
            </label>
            <label class="wide-field">
                <span>Descrizione</span>
                <input type="text" name="description">
            </label>
            <label class="check-field">
                <input type="checkbox" name="is_active" value="1" checked>
                <span>Attivo</span>
            </label>
            <button type="submit" class="primary-action">Crea gruppo</button>
        </form>
    </section>

    <div class="groups-list">
        @forelse ($groups as $group)
            <section class="group-editor {{ $group->isSystem() ? "system-group" : "" }}">
                <div class="menu-section-heading">
                    <div>
                        <h2>
                            {{ $group->name }}
                            @if ($group->isSystem())
                                <span class="system-badge">Sistema</span>
                            @endif
                        </h2>
                        <p>{{ $group->key }}</p>
                    </div>
                    @unless ($group->isSystem())
                        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                        <form method="POST" action="{{ route("gruppi.destroy", $group) }}" onsubmit="return confirm('Eliminare questo gruppo?')">
                            @csrf
                            @method("DELETE")
                            <button type="submit" class="danger-action">Elimina gruppo</button>
                        </form>
                    @endunless
                </div>

                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method="POST" action="{{ route("gruppi.update", $group) }}" class="menu-form group-edit-form">
                    @csrf
                    @method("PATCH")
                    <div class="menu-form-grid">
                        <label>
                            <span>Nome</span>
                            <input type="text" name="name" value="{{ $group->name }}" required @disabled($group->isSystem())>
                        </label>
                        <label>
                            <span>Chiave</span>
                            <input type="text" name="key" value="{{ $group->key }}" required @disabled($group->isSystem())>
                        </label>
                        <label class="wide-field">
                            <span>Descrizione</span>
                            <input type="text" name="description" value="{{ $group->description }}" @disabled($group->isSystem())>
                        </label>
                        <label class="check-field">
                            <input type="checkbox" name="is_active" value="1" @checked($group->is_active) @disabled($group->isSystem())>
                            <span>Attivo</span>
                        </label>
                        @unless ($group->isSystem())
                            <button type="submit" class="secondary-action">Salva gruppo</button>
                        @endunless
                    </div>
                </form>
            </section>
        @empty
            <div class="users-empty">Nessun gruppo utenti configurato.</div>
        @endforelse
    </div>
@endsection
