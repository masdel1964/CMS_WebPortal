{{-- Gestisce voci, collegamenti e ordine dei menu. --}}
@extends("layouts.app")

@section("title", "Menu")

@section("content")
    <div class="page-header">
        <div>
            <h1>Menu</h1>
            <p>Gestione delle voci di menu contestuali alle aree.</p>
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

    <div class="menu-editor-list">
        @forelse ($sections as $section)
            <section class="menu-section-editor">
                <div class="menu-section-heading">
                    <div>
                        <h2>{{ $section->label }}</h2>
                        <p>{{ $section->key }}</p>
                    </div>
                    <span class="page-count">{{ $section->items->count() }} voci</span>
                </div>

                <div class="menu-items-panel">
                    <h3>Voci contestuali</h3>

                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                    <form method="POST" action="{{ route("menu.items.store", $section) }}" class="menu-form menu-form-grid item-create-form">
                        @csrf
                        <input type="hidden" name="form_section_id" value="{{ $section->id }}">
                        <label>
                            <span>Etichetta</span>
                            <input type="text" name="label" value="{{ (int) old("form_section_id") === $section->id ? old("label") : "" }}" required>
                        </label>
                        <label>
                            <span>URL alternativo (facoltativo)</span>
                            <input type="text" name="url" value="{{ (int) old("form_section_id") === $section->id ? old("url") : "" }}" placeholder="/percorso oppure https://...">
                        </label>
                        <label>
                            <span>Ordine</span>
                            <input type="number" name="sort_order" value="{{ (int) old("form_section_id") === $section->id ? old("sort_order") : $section->items->count() + 1 }}" min="1" max="{{ $section->items->count() + 1 }}">
                        </label>
                        <label class="check-field">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Attiva</span>
                        </label>
                        <button type="submit" class="primary-action">Aggiungi voce</button>
                    </form>

                    <div class="table-panel menu-items-table">
                        {{-- Presenta i record disponibili con le azioni consentite. --}}
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Etichetta</th>
                                    <th>Rotta generata</th>
                                    <th>URL</th>
                                    <th>Ordine</th>
                                    <th>Stato</th>
                                    <th>Azioni</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($section->items as $item)
                                    <tr>
                                        <td>
                                            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                            <form id="item-form-{{ $item->id }}" method="POST" action="{{ route("menu.items.update", $item) }}" class="table-edit-form">
                                                @csrf
                                                @method("PATCH")
                                                <input type="hidden" name="form_item_id" value="{{ $item->id }}">
                                                <input type="hidden" name="menu_section_id" value="{{ $section->id }}">
                                                <input type="text" name="label" value="{{ (int) old("form_item_id") === $item->id ? old("label") : $item->label }}" required>
                                            </form>
                                        </td>
                                        <td>
                                            <span>{{ $item->route_name ?: "URL esterno" }}</span>
                                        </td>
                                        <td>
                                            <input form="item-form-{{ $item->id }}" type="text" name="url" value="{{ (int) old("form_item_id") === $item->id ? old("url") : ($item->url === "#" ? "" : $item->url) }}" placeholder="/percorso oppure https://...">
                                        </td>
                                        <td>
                                            <input form="item-form-{{ $item->id }}" type="number" name="sort_order" value="{{ (int) old("form_item_id") === $item->id ? old("sort_order") : $item->sort_order }}" min="1" max="{{ $section->items->count() }}">
                                        </td>
                                        <td>
                                            <label class="check-field compact-check">
                                                <input form="item-form-{{ $item->id }}" type="checkbox" name="is_active" value="1" @checked($item->is_active)>
                                                <span>Attiva</span>
                                            </label>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <button form="item-form-{{ $item->id }}" type="submit" class="secondary-action">Salva</button>
                                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                                <form method="POST" action="{{ route("menu.items.destroy", $item) }}" onsubmit="return confirm('Eliminare questa voce?')">
                                                    @csrf
                                                    @method("DELETE")
                                                    <button type="submit" class="danger-action">Elimina</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="empty-state">Nessuna voce contestuale configurata.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @empty
            <div class="users-empty">Nessuna area configurata.</div>
        @endforelse
    </div>
@endsection
