{{-- Gestisce le aree di navigazione e i gruppi abilitati. --}}
@extends("layouts.app")

@section("title", "Aree")

@section("content")
    <div class="page-header">
        <div>
            <h1>Aree</h1>
            <p>Gestione delle voci del menu orizzontale e dei gruppi abilitati.</p>
        </div>
        <div class="page-count">
            {{ $sections->count() }} aree
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create">
        <h2>Nuova area</h2>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("menu.sections.store") }}" class="menu-form">
            @csrf
            <div class="menu-form-grid">
                <label>
                    <span>Etichetta</span>
                    <input type="text" name="label" value="{{ old("label") }}" required>
                </label>
                <label>
                    <span>Chiave</span>
                    <input type="text" name="key" value="{{ old("key") }}" placeholder="generata automaticamente">
                </label>
                <label>
                    <span>Ordine</span>
                    <input type="number" name="sort_order" value="{{ old("sort_order", $nextSortOrder) }}" min="1" max="{{ $nextSortOrder }}">
                </label>
                <label class="check-field">
                    <input type="checkbox" name="is_active" value="1" checked>
                    <span>Attiva</span>
                </label>
                <button type="submit" class="primary-action">Crea area</button>
            </div>

            <div class="checkbox-panel">
                <span class="checkbox-panel-title">Gruppi abilitati</span>
                <div class="checkbox-grid">
                    @forelse ($groups as $group)
                        <label class="check-field compact-check">
                            <input type="checkbox" name="group_ids[]" value="{{ $group->id }}" @checked($group->key === \App\Models\UserGroup::SUPERVISOR_KEY) @disabled($group->key === \App\Models\UserGroup::SUPERVISOR_KEY)>
                            <span>{{ $group->name }}{{ $group->key === \App\Models\UserGroup::SUPERVISOR_KEY ? " - sistema" : "" }}</span>
                        </label>
                    @empty
                        <span class="empty-state">Nessun gruppo disponibile.</span>
                    @endforelse
                </div>
            </div>
        </form>
    </section>

    <div class="menu-editor-list">
        @forelse ($sections as $section)
            <section class="menu-section-editor">
                <div class="menu-section-heading">
                    <div>
                        <h2>{{ $section->label }}</h2>
                        <p>{{ $section->key }}</p>
                    </div>
                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                    <form method="POST" action="{{ route("menu.sections.destroy", $section) }}" onsubmit="return confirm('Eliminare questa area e tutte le sue voci di menu?')">
                        @csrf
                        @method("DELETE")
                        <button type="submit" class="danger-action">Elimina area</button>
                    </form>
                </div>

                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method="POST" action="{{ route("menu.sections.update", $section) }}" class="menu-form">
                    @csrf
                    @method("PATCH")
                    <div class="menu-form-grid">
                        <label>
                            <span>Etichetta</span>
                            <input type="text" name="label" value="{{ old("label", $section->label) }}" required>
                        </label>
                        <label>
                            <span>Chiave</span>
                            <input type="text" name="key" value="{{ old("key", $section->key) }}" required>
                        </label>
                        <label>
                            <span>Ordine</span>
                            <input type="number" name="sort_order" value="{{ old("sort_order", $section->sort_order) }}" min="1">
                        </label>
                        <label class="check-field">
                            <input type="checkbox" name="is_active" value="1" @checked($section->is_active)>
                            <span>Attiva</span>
                        </label>
                        <button type="submit" class="secondary-action">Salva area</button>
                    </div>

                    <div class="checkbox-panel">
                        <span class="checkbox-panel-title">Gruppi abilitati</span>
                        <div class="checkbox-grid">
                            @forelse ($groups as $group)
                                <label class="check-field compact-check">
                                    <input type="checkbox" name="group_ids[]" value="{{ $group->id }}" @checked($section->groups->contains($group) || $group->key === \App\Models\UserGroup::SUPERVISOR_KEY) @disabled($group->key === \App\Models\UserGroup::SUPERVISOR_KEY)>
                                    <span>{{ $group->name }}{{ $group->key === \App\Models\UserGroup::SUPERVISOR_KEY ? " - sistema" : "" }}</span>
                                </label>
                            @empty
                                <span class="empty-state">Nessun gruppo disponibile.</span>
                            @endforelse
                        </div>
                    </div>
                </form>
            </section>
        @empty
            <div class="users-empty">Nessuna area configurata.</div>
        @endforelse
    </div>
@endsection
