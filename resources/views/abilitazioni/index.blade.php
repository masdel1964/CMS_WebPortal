{{-- Gestisce utenti assegnati ai gruppi e filtri di ricerca. --}}
@extends("layouts.app")

@section("title", "Abilitazioni")

@section("content")
    <div class="page-header">
        <div>
            <h1>Abilitazioni</h1>
            <p>Associazione degli utenti ai gruppi del portale.</p>
        </div>
        <div class="page-count">
            {{ $groups->total() }} gruppi
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <div class="abilitazioni-workspace">
        <aside class="abilitazioni-groups-panel">
            <div class="checkbox-panel-title">Gruppi</div>
            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
            <form method="GET" action="{{ route("abilitazioni.index") }}" class="per-page-form compact-per-page-form">
                @foreach (request()->except(["groups_per_page", "group_page"]) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $nestedValue)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $nestedValue }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label>
                    <span>Record per pagina</span>
                    <select name="groups_per_page" onchange="this.form.submit()">
                        @foreach ([10, 18, 30, 50] as $option)
                            <option value="{{ $option }}" @selected($groupsPerPage === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
            <div class="abilitazioni-group-list">
                @forelse ($groups as $group)
                    <a href="{{ route("abilitazioni.index", array_merge(request()->except(["group", "users_page"]), ["group" => $group->id])) }}" class="abilitazioni-group-link {{ $selectedGroup?->id === $group->id ? "active" : "" }} {{ $group->isSystem() ? "system-group-link" : "" }}">
                        <span>
                            <strong>{{ $group->name }}</strong>
                            <small>{{ $group->key }}</small>
                        </span>
                        <em>{{ $group->users_count }}</em>
                    </a>
                @empty
                    <div class="users-empty">Nessun gruppo utenti configurato.</div>
                @endforelse
            </div>

            @if ($groups->hasPages())
                @php
                    $groupCurrentPage = $groups->currentPage();
                    $groupLastPage = $groups->lastPage();
                    $groupStartPage = max(1, $groupCurrentPage - 1);
                    $groupEndPage = min($groupLastPage, $groupCurrentPage + 1);
                @endphp
                <nav class="pagination-panel compact-pagination" aria-label="Paginazione gruppi">
                    <div class="pagination-summary">Gruppi {{ $groups->firstItem() }}-{{ $groups->lastItem() }} di {{ $groups->total() }}</div>
                    <div class="pagination-controls">
                        @if ($groups->onFirstPage())
                            <span class="pagination-button disabled">Precedente</span>
                        @else
                            <a class="pagination-button" href="{{ $groups->previousPageUrl() }}" rel="prev">Precedente</a>
                        @endif

                        @if ($groupStartPage > 1)
                            <a class="pagination-button page-number" href="{{ $groups->url(1) }}">1</a>
                            @if ($groupStartPage > 2)
                                <span class="pagination-gap">...</span>
                            @endif
                        @endif

                        @for ($page = $groupStartPage; $page <= $groupEndPage; $page++)
                            @if ($page === $groupCurrentPage)
                                <span class="pagination-button page-number active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="pagination-button page-number" href="{{ $groups->url($page) }}">{{ $page }}</a>
                            @endif
                        @endfor

                        @if ($groupEndPage < $groupLastPage)
                            @if ($groupEndPage < $groupLastPage - 1)
                                <span class="pagination-gap">...</span>
                            @endif
                            <a class="pagination-button page-number" href="{{ $groups->url($groupLastPage) }}">{{ $groupLastPage }}</a>
                        @endif

                        @if ($groups->hasMorePages())
                            <a class="pagination-button" href="{{ $groups->nextPageUrl() }}" rel="next">Successivo</a>
                        @else
                            <span class="pagination-button disabled">Successivo</span>
                        @endif
                    </div>
                </nav>
            @endif
        </aside>

        <section class="abilitazioni-users-panel">
            @if ($selectedGroup)
                @php
                    $canManageGroup = $selectedGroup->key !== \App\Models\UserGroup::GENERIC_KEY;
                @endphp
                <div class="abilitazioni-selected-heading">
                    <div>
                        <h2>
                            {{ $selectedGroup->name }}
                            @if ($selectedGroup->isSystem())
                                <span class="system-badge">Sistema</span>
                            @endif
                        </h2>
                        @if ($selectedGroup->description)
                            <p>{{ $selectedGroup->description }}</p>
                        @endif
                        @if ($selectedGroup->key === \App\Models\UserGroup::GENERIC_KEY)
                            <p>Il gruppo generico e obbligatorio per tutti gli utenti e garantisce l accesso alla dashboard.</p>
                        @elseif ($selectedGroup->key === \App\Models\UserGroup::SUPERVISOR_KEY)
                            <p>L utente supervisor resta sempre in questo gruppo; gli altri utenti possono essere aggiunti o rimossi.</p>
                        @endif
                    </div>
                    <span class="abilitazioni-count">{{ $selectedGroup->users_count }} utenti</span>
                </div>

                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method="GET" action="{{ route("abilitazioni.index") }}" class="abilitazioni-filter-form">
                    <input type="hidden" name="group" value="{{ $selectedGroup->id }}">
                    <input type="hidden" name="groups_per_page" value="{{ $groupsPerPage }}">
                    <label>
                        <span>Cerca utenti</span>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Nome o email">
                    </label>
                    <label>
                        <span>Stato nel gruppo</span>
                        <select name="membership">
                            <option value="all" @selected($membership === "all")>Tutti</option>
                            <option value="assigned" @selected($membership === "assigned")>Associati</option>
                            <option value="unassigned" @selected($membership === "unassigned")>Non associati</option>
                        </select>
                    </label>
                    <label>
                        <span>Record per pagina</span>
                        <select name="users_per_page">
                            @foreach ([15, 30, 50, 100] as $option)
                                <option value="{{ $option }}" @selected($usersPerPage === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="secondary-action">Filtra</button>
                    <a href="{{ route("abilitazioni.index", ["group" => $selectedGroup->id, "groups_per_page" => $groupsPerPage, "users_per_page" => $usersPerPage]) }}" class="secondary-action">Reset</a>
                </form>

                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method="POST" action="{{ route("abilitazioni.users.bulk", $selectedGroup) }}" class="abilitazioni-bulk-form">
                    @csrf
                    <input type="hidden" name="q" value="{{ $search }}">
                    <input type="hidden" name="membership" value="{{ $membership }}">
                    <input type="hidden" name="users_per_page" value="{{ $usersPerPage }}">

                    @if ($canManageGroup)
                        <div class="abilitazioni-actions-bar">
                            <div>
                                <button type="submit" name="bulk_action" value="attach_selected" class="secondary-action">Associa selezionati</button>
                                <button type="submit" name="bulk_action" value="detach_selected" class="danger-action">Rimuovi selezionati</button>
                            </div>
                            <div>
                                <button type="submit" name="bulk_action" value="attach_filtered" class="secondary-action" @disabled(strlen($search) < 2) onclick="return confirm('Associare tutti gli utenti filtrati?')">Associa filtro</button>
                                <button type="submit" name="bulk_action" value="detach_filtered" class="danger-action" @disabled(strlen($search) < 2) onclick="return confirm('Rimuovere tutti gli utenti filtrati dal gruppo?')">Rimuovi filtro</button>
                            </div>
                        </div>
                    @endif

                    <div class="table-wrapper abilitazioni-table-wrapper">
                        {{-- Presenta i record disponibili con le azioni consentite. --}}
                        <table class="data-table abilitazioni-users-table">
                            <thead>
                                <tr>
                                    @if ($canManageGroup)
                                        <th class="select-column"><input type="checkbox" data-select-visible-users></th>
                                    @endif
                                    <th>Utente</th>
                                    <th>Email</th>
                                    <th>Privilegio</th>
                                    <th>Stato account</th>
                                    <th>Nel gruppo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    @php
                                        $isAssigned = $assignedUserIds->contains($user->id);
                                    @endphp
                                    <tr>
                                        @if ($canManageGroup)
                                            <td class="select-column">
                                                @if ($user->isSupervisor())
                                                    <span class="locked-membership" title="Supervisor obbligatorio">-</span>
                                                @else
                                                    <input type="checkbox" name="user_ids[]" value="{{ $user->id }}">
                                                @endif
                                            </td>
                                        @endif
                                        <td><strong>{{ $user->name }}</strong></td>
                                        <td class="field-value">{{ $user->email }}</td>
                                        <td>{{ $user->privilege_level === \App\Models\User::PRIVILEGE_ADMIN ? "Amministratore" : "Utente" }}</td>
                                        <td>{{ $user->is_active ? "Attivo" : "Disabilitato" }}</td>
                                        <td>
                                            <span class="membership-badge {{ $isAssigned ? "is-assigned" : "is-unassigned" }}">
                                                {{ $isAssigned ? "Associato" : "Non associato" }}
                                            </span>
                                            @if ($selectedGroup->key === \App\Models\UserGroup::SUPERVISOR_KEY && $user->isSupervisor())
                                                <span class="locked-membership-label">Obbligatorio</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManageGroup ? 6 : 5 }}" class="empty-table-cell">Nessun utente trovato.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>

                @php
                    $userCurrentPage = $users->currentPage();
                    $userLastPage = $users->lastPage();
                    $userStartPage = max(1, $userCurrentPage - 2);
                    $userEndPage = min($userLastPage, $userCurrentPage + 2);
                @endphp
                <nav class="pagination-panel abilitazioni-users-pagination" aria-label="Paginazione utenti">
                    <div class="pagination-summary">
                        @if ($users->total() > 0)
                            Utenti {{ $users->firstItem() }}-{{ $users->lastItem() }} di {{ $users->total() }}
                        @else
                            0 utenti
                        @endif
                    </div>
                    <div class="pagination-controls">
                        @if ($users->onFirstPage())
                            <span class="pagination-button disabled">Precedente</span>
                        @else
                            <a class="pagination-button" href="{{ $users->previousPageUrl() }}" rel="prev">Precedente</a>
                        @endif

                        @if ($userStartPage > 1)
                            <a class="pagination-button page-number" href="{{ $users->url(1) }}">1</a>
                            @if ($userStartPage > 2)
                                <span class="pagination-gap">...</span>
                            @endif
                        @endif

                        @for ($page = $userStartPage; $page <= $userEndPage; $page++)
                            @if ($page === $userCurrentPage)
                                <span class="pagination-button page-number active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="pagination-button page-number" href="{{ $users->url($page) }}">{{ $page }}</a>
                            @endif
                        @endfor

                        @if ($userEndPage < $userLastPage)
                            @if ($userEndPage < $userLastPage - 1)
                                <span class="pagination-gap">...</span>
                            @endif
                            <a class="pagination-button page-number" href="{{ $users->url($userLastPage) }}">{{ $userLastPage }}</a>
                        @endif

                        @if ($users->hasMorePages())
                            <a class="pagination-button" href="{{ $users->nextPageUrl() }}" rel="next">Successivo</a>
                        @else
                            <span class="pagination-button disabled">Successivo</span>
                        @endif
                    </div>
                </nav>
            @else
                <div class="users-empty">Seleziona o crea un gruppo utenti.</div>
            @endif
        </section>
    </div>

    {{-- Gestisce selezione e invio degli utenti associati al gruppo. --}}
    <script>
        document.querySelectorAll("[data-select-visible-users]").forEach((toggle) => {
            toggle.addEventListener("change", () => {
                toggle.closest("table").querySelectorAll('tbody input[type="checkbox"]').forEach((checkbox) => {
                    checkbox.checked = toggle.checked;
                });
            });
        });
    </script>
@endsection