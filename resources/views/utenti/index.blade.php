{{-- Gestisce account, ruoli, sedi e abilitazione degli utenti. --}}
@extends("layouts.app")

@section("title", "Utenti")

@section("content")
    @php
        $localUserCreationEnabled = $authMode !== \App\Models\AppSetting::AUTH_MODE_LDAP;
    @endphp

    <div class="users-page">
    <div class="page-header">
        <div>
            <h1>Utenti</h1>
            <p>Gestione utenti applicativi e relativi privilegi.</p>
        </div>
        <div class="page-count">
            {{ $users->total() }} di {{ $totalUsers }} utenti
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create users-filter-panel">
        <div class="menu-section-heading">
            <div>
                <h2>Elenco utenti</h2>
                <p>Filtra gli utenti per nome, email, origine, stato e privilegio.</p>
            </div>
            <a class="secondary-action" href="{{ route("utenti.export", request()->query()) }}">Esporta CSV</a>
        </div>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="GET" action="{{ route("utenti.index") }}" class="menu-form menu-form-grid users-filter-form">
            <label class="users-filter-search">
                Ricerca
                <input type="text" name="q" value="{{ request("q") }}" placeholder="Nome o email">
            </label>
            <label>
                Origine
                <select name="auth_source">
                    <option value="">Tutte</option>
                    <option value="{{ \App\Models\User::AUTH_SOURCE_LOCAL }}" @selected(request("auth_source") === \App\Models\User::AUTH_SOURCE_LOCAL)>Locale</option>
                    <option value="{{ \App\Models\User::AUTH_SOURCE_LDAP }}" @selected(request("auth_source") === \App\Models\User::AUTH_SOURCE_LDAP)>LDAP</option>
                </select>
            </label>
            <label>
                Stato
                <select name="status">
                    <option value="">Tutti</option>
                    <option value="active" @selected(request("status") === "active")>Abilitati</option>
                    <option value="inactive" @selected(request("status") === "inactive")>Disabilitati</option>
                </select>
            </label>
            <label>
                Privilegio
                <select name="privilege">
                    <option value="">Tutti</option>
                    <option value="admin" @selected(request("privilege") === "admin")>Amministratori</option>
                    <option value="user" @selected(request("privilege") === "user")>Utenti generici</option>
                </select>
            </label>
            <label>
                Record per pagina
                <select name="per_page">
                    @foreach ([15, 30, 50, 100] as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <div class="users-filter-actions">
                <button type="submit" class="primary-action">Filtra</button>
                <button type="button" class="secondary-action" onclick="window.location.href='{{ route("utenti.index") }}'">Reset</button>
            </div>
        </form>
    </section>

    <section class="menu-editor-create users-editor-create">
        <h2>Nuovo utente</h2>
        @if (! $localUserCreationEnabled)
            <div class="notice notice-error">La creazione di utenti locali e disabilitata quando l autenticazione e solo LDAP.</div>
        @else
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("utenti.store") }}" class="menu-form menu-form-grid">
            @csrf
            <label>
                <span>Nome</span>
                <input type="text" name="name" value="{{ old("name") }}" required>
            </label>
            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old("email") }}" required>
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" required>
            </label>
            <label>
                <span>Privilegio</span>
                <select name="privilege_level" required>
                    <option value="1" @selected((int) old("privilege_level", 1) === 1)>Utente</option>
                    <option value="0" @selected((int) old("privilege_level", 1) === 0)>Admin</option>
                </select>
            </label>
            <label>
                <span>Stabilimento</span>
                <select name="site_id" required>
                    @foreach ($sites as $site)
                        <option value="{{ $site->id }}" @selected((int) old("site_id", $sites->firstWhere("is_headquarters", true)?->id) === $site->id)>
                            {{ $site->name }}{{ $site->is_headquarters ? " (HQ)" : "" }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="primary-action">Crea utente</button>
        </form>
        @endif
    </section>

    <div class="table-panel users-management-table">
        {{-- Presenta i record disponibili con le azioni consentite. --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th class="users-col-name">Nome</th>
                    <th class="users-col-email">Email</th>
                    <th>Stabilimento</th>
                    <th class="users-col-password">Pwd</th>
                    <th class="users-col-privilege">Priv.</th>
                    <th class="users-col-source">Orig.</th>
                    <th class="users-col-status">St.</th>
                    <th class="users-col-date">Creato</th>
                    <th class="users-col-date">Agg.</th>
                    <th class="users-col-actions">Azioni</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="{{ $user->is_active ? "" : "user-row-disabled" }}">
                        <td class="user-identity-cell">
                            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                            <form id="user-form-{{ $user->id }}" method="POST" action="{{ route("utenti.update", $user) }}" class="table-edit-form">
                                @csrf
                                @method("PATCH")
                                <input class="user-name-input" type="text" name="name" value="{{ $user->name }}" required @disabled($user->isSupervisor())>
                            </form>
                        </td>
                        <td class="user-email-cell">
                            <input form="user-form-{{ $user->id }}" type="email" name="email" value="{{ $user->email }}" required @disabled($user->isSupervisor())>
                        </td>
                        <td>
                            @if ($user->isSupervisor())
                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                <form id="supervisor-site-form-{{ $user->id }}" method="POST" action="{{ route("utenti.supervisor-site", $user) }}">
                                    @csrf
                                    @method("PATCH")
                                </form>
                            @endif
                            <select form="{{ $user->isSupervisor() ? "supervisor-site-form-".$user->id : "user-form-".$user->id }}" name="site_id" required>
                                @foreach ($sites as $site)
                                    <option value="{{ $site->id }}" @selected($user->site_id === $site->id)>{{ $site->name }}{{ $site->is_headquarters ? " (HQ)" : "" }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            @if ($user->isSupervisor())
                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                <form id="supervisor-password-form-{{ $user->id }}" method="POST" action="{{ route("utenti.supervisor-password", $user) }}" class="table-edit-form">
                                    @csrf
                                    @method("PATCH")
                                    <input type="password" name="password" placeholder="Pwd" required>
                                </form>
                            @else
                                <input form="user-form-{{ $user->id }}" type="password" name="password" placeholder="Pwd">
                            @endif
                        </td>
                        <td>
                            @if ($user->isSupervisor())
                                <span class="locked-privilege">Admin fisso</span>
                            @else
                                <select form="user-form-{{ $user->id }}" name="privilege_level" required>
                                    <option value="1" @selected($user->privilege_level === \App\Models\User::PRIVILEGE_USER)>Utente</option>
                                    <option value="0" @selected($user->privilege_level === \App\Models\User::PRIVILEGE_ADMIN)>Admin</option>
                                </select>
                            @endif
                        </td>
                        <td>
                            <span class="status-badge {{ $user->auth_source === \App\Models\User::AUTH_SOURCE_LDAP ? "status-wait" : "status-ok" }}">
                                {{ $user->auth_source === \App\Models\User::AUTH_SOURCE_LDAP ? "LDAP" : "Locale" }}
                            </span>
                        </td>
                        <td>
                            @if ($user->isSupervisor())
                                <span class="status-badge status-ok">Abilitato</span>
                            @else
                                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                <form method="POST" action="{{ route("utenti.stato", $user) }}" class="status-toggle-form">
                                    @csrf
                                    @method("PATCH")
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="check-field compact-check user-status-toggle">
                                        <input type="checkbox" name="is_active" value="1" @checked($user->is_active) onchange="if (confirm(this.checked ? 'Abilitare questo utente?' : 'Disabilitare questo utente?')) { this.form.submit(); } else { this.checked = ! this.checked; }">
                                        <span>{{ $user->is_active ? "Abil." : "Disab." }}</span>
                                    </label>
                                </form>
                            @endif
                        </td>
                        <td>{{ $user->created_at?->timezone(config("app.timezone"))->format("d/m/y H:i") ?? "-" }}</td>
                        <td>{{ $user->updated_at?->timezone(config("app.timezone"))->format("d/m/y H:i") ?? "-" }}</td>
                        <td>
                            <div class="table-actions">
                                @if ($user->isSupervisor())
                                    <button form="supervisor-password-form-{{ $user->id }}" type="submit" class="secondary-action compact-table-action" title="Aggiorna password" aria-label="Aggiorna password">P</button>
                                    <button form="supervisor-site-form-{{ $user->id }}" type="submit" class="secondary-action compact-table-action" title="Salva stabilimento" aria-label="Salva stabilimento">S</button>
                                    <span class="locked-privilege">Sistema</span>
                                @else
                                    <button form="user-form-{{ $user->id }}" type="submit" class="secondary-action compact-table-action" title="Salva" aria-label="Salva">S</button>
                                    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                                    <form method="POST" action="{{ route("utenti.destroy", $user) }}" onsubmit="return confirm('Cancellare questo utente?')">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="danger-action compact-table-action" title="Elimina" aria-label="Elimina">E</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="10" class="empty-state">Nessun utente registrato.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @php
        $currentPage = $users->currentPage();
        $lastPage = $users->lastPage();
        $startPage = max(1, $currentPage - 2);
        $endPage = min($lastPage, $currentPage + 2);
    @endphp
    <nav class="pagination-panel log-pagination" aria-label="Paginazione utenti">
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

            @if ($startPage > 1)
                <a class="pagination-button page-number" href="{{ $users->url(1) }}">1</a>
                @if ($startPage > 2)
                    <span class="pagination-gap">...</span>
                @endif
            @endif

            @for ($page = $startPage; $page <= $endPage; $page++)
                @if ($page === $currentPage)
                    <span class="pagination-button page-number active" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pagination-button page-number" href="{{ $users->url($page) }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($endPage < $lastPage)
                @if ($endPage < $lastPage - 1)
                    <span class="pagination-gap">...</span>
                @endif
                <a class="pagination-button page-number" href="{{ $users->url($lastPage) }}">{{ $lastPage }}</a>
            @endif

            @if ($users->hasMorePages())
                <a class="pagination-button" href="{{ $users->nextPageUrl() }}" rel="next">Successivo</a>
            @else
                <span class="pagination-button disabled">Successivo</span>
            @endif
        </div>
    </nav>
    </div>
@endsection
