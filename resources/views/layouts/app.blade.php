{{-- Compone testata e navigazione in base all’utente e alle abilitazioni. --}}
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', \App\Models\AppSetting::organizationName())</title>
    @php
        $portalLayout = \App\Models\AppSetting::layoutSettings();
        $navigationClass = "navigation-".$portalLayout["navigation"].($portalLayout["dark"] ? " palette-dark" : "");
    @endphp
    <style>
        :root {
            --color-header: {{ $portalLayout["colors"]["header"] }};
            --color-navigation: {{ $portalLayout["colors"]["navigation"] }};
            --color-accent: {{ $portalLayout["colors"]["accent"] }};
            --color-background: {{ $portalLayout["colors"]["background"] }};
            --color-surface: {{ $portalLayout["colors"]["surface"] }};
            --color-text: {{ $portalLayout["colors"]["text"] }};
        }
    </style>
        <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">

    
</head>
<body class="{{ $navigationClass }}">
    @php
        $organizationName = \App\Models\AppSetting::organizationName();
        $organizationLogoPath = \App\Models\AppSetting::organizationLogoPath();
        $organizationLogoUrl = $organizationLogoPath ? \Illuminate\Support\Facades\Storage::url($organizationLogoPath) : asset("images/logo_default.png");
        $currentUser = Auth::user();
        $menuSections = [];

        if (Schema::hasTable("menu_sections") && Schema::hasTable("menu_items")) {
            $menuGroupsEnabled = Schema::hasTable("user_groups") && Schema::hasTable("menu_section_user_group") && Schema::hasTable("user_group_user");
            $userGroupIds = collect();
            $hasAdminMenuGroup = false;

            if ($menuGroupsEnabled && $currentUser) {
                $activeUserGroups = $currentUser->groups()
                    ->where("user_groups.is_active", true)
                    ->get(["user_groups.id", "user_groups.key"]);
                $userGroupIds = $activeUserGroups->pluck("id");
                $hasAdminMenuGroup = $activeUserGroups->contains("key", \App\Models\UserGroup::SUPERVISOR_KEY);
            }

            $storedSections = \App\Models\MenuSection::query()
                ->active()
                ->with([
                    "items" => fn ($query) => $query->active()
                        ->when(! \App\Models\AppSetting::printsEnabled(), fn ($query) => $query->where("route_name", "!=", "stampe.index"))
                        ->ordered(),
                    "groups" => fn ($query) => $query->active()->ordered(),
                ])
                ->ordered()
                ->get()
                ->filter(function ($section) use ($hasAdminMenuGroup, $menuGroupsEnabled, $userGroupIds) {
                    if (! $menuGroupsEnabled) {
                        return ! $section->is_admin_only || $hasAdminMenuGroup;
                    }

                    if ($section->groups->isNotEmpty()) {
                        return $section->groups->pluck("id")->intersect($userGroupIds)->isNotEmpty();
                    }

                    return ! $section->is_admin_only || $hasAdminMenuGroup;
                })
                ->sortBy(function ($section) {
                    $systemPriority = ["dashboard" => 1, "amministrazione" => 2];

                    return [$section->isSystem() ? 0 : 1, $systemPriority[$section->key] ?? 100, $section->sort_order];
                })
                ->values();

            foreach ($storedSections as $section) {
                $items = $section->items->map(function ($item) {
                    return [
                        "label" => $item->label,
                        "href" => $item->href(),
                        "active" => $item->isCurrent(),
                    ];
                })->all();

                $menuSections[$section->key] = [
                    "label" => $section->label,
                    "active" => collect($items)->contains(fn ($item) => $item["active"]),
                    "items" => $items,
                ];
            }
        }

        if (empty($menuSections)) {
            $menuSections = [
                "dashboard" => [
                    "label" => "Dashboard",
                    "active" => request()->routeIs("dashboard") || (\App\Models\AppSetting::printsEnabled() && request()->routeIs("stampe.*")),
                    "items" => array_filter([
                        ["label" => "Panoramica", "href" => route("dashboard"), "active" => request()->routeIs("dashboard")],
                        \App\Models\AppSetting::printsEnabled() ? ["label" => "Stampe", "href" => route("stampe.index"), "active" => request()->routeIs("stampe.*")] : null,
                    ]),
                ],
            ];

            if ($hasAdminMenuGroup ?? false) {
                $menuSections["amministrazione"] = [
                    "label" => "Supervisor",
                    "active" => request()->routeIs("configurazione.*") || request()->routeIs("stabilimenti.*") || request()->routeIs("utenti.*") || request()->routeIs("gruppi.*") || request()->routeIs("aree.*") || request()->routeIs("menu.*") || request()->routeIs("layout.*") || request()->routeIs("abilitazioni.*") || request()->routeIs("sessioni.*") || request()->routeIs("log-sistema.*") || request()->routeIs("jobs.*") || request()->routeIs("info-system.*") || request()->routeIs("attivita-pianificate.*") || request()->routeIs("stato-servizi.*") || request()->routeIs("tabelle-sistema.*") || request()->routeIs("modules.*"),
                    "items" => [
                        ["label" => "Configurazione", "href" => route("configurazione.index"), "active" => request()->routeIs("configurazione.*")],
                        ["label" => "Aree", "href" => route("aree.index"), "active" => request()->routeIs("aree.*")],
                        ["label" => "Menu", "href" => route("menu.index"), "active" => request()->routeIs("menu.*")],
                        ["label" => "Layout", "href" => route("layout.index"), "active" => request()->routeIs("layout.*")],
                        ["label" => "Stabilimenti", "href" => route("stabilimenti.index"), "active" => request()->routeIs("stabilimenti.*")],
                        ["label" => "Gruppi", "href" => route("gruppi.index"), "active" => request()->routeIs("gruppi.*")],
                        ["label" => "Utenti", "href" => route("utenti.index"), "active" => request()->routeIs("utenti.*")],
                        ["label" => "Abilitazioni", "href" => route("abilitazioni.index"), "active" => request()->routeIs("abilitazioni.*")],
                        ["label" => "Sessioni", "href" => route("sessioni.index"), "active" => request()->routeIs("sessioni.*")],
                        ["label" => "Job di sistema", "href" => route("jobs.index"), "active" => request()->routeIs("jobs.*")],
                        ["label" => "Info system", "href" => route("info-system.index"), "active" => request()->routeIs("info-system.*")],
                        ["label" => "Attività pianificate", "href" => route("attivita-pianificate.index"), "active" => request()->routeIs("attivita-pianificate.*")],
                        ["label" => "Log di sistema", "href" => route("log-sistema.index"), "active" => request()->routeIs("log-sistema.*")],
                        ["label" => "Stato servizi", "href" => route("stato-servizi.index"), "active" => request()->routeIs("stato-servizi.*")],
                        ["label" => "Tabelle di sistema", "href" => route("tabelle-sistema.index"), "active" => request()->routeIs("tabelle-sistema.*")],
                        ["label" => "Moduli", "href" => route("modules.index"), "active" => request()->routeIs("modules.*")],
                    ],
                ];

            }
        }

        $activeMenu = collect($menuSections)->filter(fn ($section) => $section["active"])->keys()->first() ?? array_key_first($menuSections);
    @endphp

    <!-- AREA 1: Testata -->
    <header class="header">
        <div class="logo">
            <img src="{{ $organizationLogoUrl }}" alt="{{ $organizationName }}">
        </div>
        <div class="auth">
            @guest
                <a href="{{ route('login') }}">Login</a>
            @else
                <span class="datetime" id="datetime"></span>
                <span>{{ Auth::user()->name }}</span>
                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                    Logout
                </a>
                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            @endguest
        </div>
    </header>

    <!-- AREA 2: Menu orizzontale -->
    <nav class="main-menu">
        <ul>
            @foreach ($menuSections as $menuKey => $section)
                <li>
                    <button
                        type="button"
                        class="main-menu-button {{ $menuKey === $activeMenu ? "active" : "" }}"
                        data-menu-trigger="{{ $menuKey }}"
                        aria-controls="side-menu-{{ $menuKey }}"
                        aria-expanded="{{ $menuKey === $activeMenu ? "true" : "false" }}"
                    >
                        {{ $section["label"] }}
                    </button>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="container sidebar-open">
        <!-- AREA 3: Menu verticale contestuale -->
        @foreach ($menuSections as $menuKey => $section)
            <aside
                class="side-menu {{ $menuKey === $activeMenu ? "active" : "" }}"
                id="side-menu-{{ $menuKey }}"
                data-menu-panel="{{ $menuKey }}"
            >
                <div class="side-menu-title">{{ $section["label"] }}</div>
                @if (! empty($section["items"]))
                    <ul>
                        @foreach ($section["items"] as $item)
                            <li>
                                <a href="{{ $item["href"] }}" class="{{ $item["active"] ? "active" : "" }}">
                                    {{ $item["label"] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        @endforeach

        <!-- AREA 4: Corpo centrale -->
        <main class="content">
            @yield('content')
        </main>
    </div>


    {{-- Gestisce i menu della navigazione e aggiorna data e ora. --}}
    <script>
        const menuTriggers = document.querySelectorAll('[data-menu-trigger]');
        const menuPanels = document.querySelectorAll('[data-menu-panel]');
        const pageContainer = document.querySelector('.container');

        function activateMenu(menuKey) {
            menuTriggers.forEach((trigger) => {
                const isActive = trigger.dataset.menuTrigger === menuKey;
                trigger.classList.toggle('active', isActive);
                trigger.setAttribute('aria-expanded', isActive ? 'true' : 'false');
            });

            menuPanels.forEach((panel) => {
                panel.classList.toggle('active', panel.dataset.menuPanel === menuKey);
            });

            pageContainer.classList.add('sidebar-open');
        }

        menuTriggers.forEach((trigger) => {
            trigger.addEventListener('click', () => activateMenu(trigger.dataset.menuTrigger));
        });

        function updateDateTime() {
            const datetime = document.getElementById('datetime');

            if (! datetime) {
                return;
            }

            const now = new Date();
            datetime.textContent =
                now.toLocaleDateString('it-IT') + ' ' + now.toLocaleTimeString('it-IT');
        }
        setInterval(updateDateTime, 1000);
        updateDateTime();
    </script>
</body>
</html>
