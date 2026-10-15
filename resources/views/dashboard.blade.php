{{-- Mostra i widget abilitati e il meteo dello stabilimento. --}}
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = Auth::user();
        $organizationName = \App\Models\AppSetting::organizationName();
        $authSource = $user?->auth_source === \App\Models\User::AUTH_SOURCE_LDAP ? 'LDAP' : 'Locale';
        $activeGroups = $user ? $user->groups()->where('user_groups.is_active', true)->get(['user_groups.name', 'user_groups.key']) : collect();
        $groupNames = $activeGroups->pluck('name');
        $hasAdminMenuGroup = $activeGroups->contains('key', \App\Models\UserGroup::SUPERVISOR_KEY);
        $privilegeLabel = $hasAdminMenuGroup ? 'Amministratore' : 'Utente';
        $printsEnabled = \App\Models\AppSetting::printsEnabled();
        $dashboardWidgets = $dashboardWidgets ?? \App\Models\AppSetting::dashboardWidgets();
    @endphp

    <section class='dashboard-overview'>
        <div class='dashboard-hero-panel'>
            <div>
                <span class='dashboard-kicker'>Panoramica</span>
                <h1>Benvenuto, {{ $user?->name }}</h1>
                <p>{{ $organizationName }} raccoglie strumenti, funzioni operative e informazioni del portale in un'unica area di lavoro.</p>
            </div>
            @if (($dashboardWidgets["date"] ?? true) || ($dashboardWidgets["weather"] ?? true))
            <div class='dashboard-side-widgets'>
                @if ($dashboardWidgets["date"] ?? true)
                <div class='dashboard-date-box'>
                    <span>{{ now()->timezone(config('app.timezone'))->locale('it')->translatedFormat('l') }}</span>
                    <strong>{{ now()->timezone(config('app.timezone'))->format('d/m/Y') }}</strong>
                </div>
                @endif

                @if ($dashboardWidgets["weather"] ?? true)
                <div class='dashboard-weather-box'>
                    <span>Meteo {{ $weather['location'] ?? 'locale' }}</span>
                    @if ($weather['available'] ?? false)
                        <strong>{{ $weather['temperature'] }}&deg;C</strong>
                        <small>{{ $weather['condition'] }} · vento {{ $weather['wind'] }} km/h</small>
                    @else
                        <strong>N/D</strong>
                        <small>{{ $weather['message'] ?? 'Meteo non disponibile' }}</small>
                    @endif
                </div>
                @endif
            </div>
            @endif
        </div>

        @if ($dashboardWidgets["summary"] ?? true)
        <div class='dashboard-summary-grid'>
            <div class='dashboard-summary-card'>
                <span>Profilo</span>
                <strong>{{ $privilegeLabel }}</strong>
            </div>
            <div class='dashboard-summary-card'>
                <span>Accesso</span>
                <strong>{{ $authSource }}</strong>
            </div>
            <div class='dashboard-summary-card'>
                <span>Gruppi</span>
                <strong>{{ $groupNames->count() ?: 'Nessuno' }}</strong>
            </div>
        </div>
        @endif

        @if (($dashboardWidgets["quick_actions"] ?? true) || ($dashboardWidgets["profile"] ?? true))
        <div class='dashboard-content-grid'>
            @if ($dashboardWidgets["quick_actions"] ?? true)
            <section class='dashboard-panel'>
                <div class='dashboard-panel-heading'>
                    <h2>Azioni rapide</h2>
                    <p>Collegamenti principali disponibili per il tuo profilo.</p>
                </div>
                @if ($supervisorUsesDefaultPassword ?? false)
                    <div class="dashboard-security-warning" role="alert">
                        <strong>Attenzione: password supervisor predefinita ancora attiva</strong>
                        <p>Per proteggere il portale, modifica subito la password iniziale del supervisor.</p>
                        <a href="{{ route("profile.edit") }}">Cambia password ora</a>
                    </div>
                @endif
                <div class='dashboard-quick-actions'>
                    <a href='{{ route('profile.edit') }}' class='dashboard-action-link'>Profilo personale</a>
                    @if ($printsEnabled)
                        <a href='{{ route('stampe.index') }}' class='dashboard-action-link'>Stampe</a>
                    @endif
                    @if ($hasAdminMenuGroup)
                        <a href='{{ route('configurazione.index') }}' class='dashboard-action-link'>Configurazione</a>
                        <a href='{{ route('utenti.index') }}' class='dashboard-action-link'>Utenti</a>
                        <a href='{{ route('log-sistema.index') }}' class='dashboard-action-link'>Log di sistema</a>
                    @endif
                </div>
            </section>
            @endif

            @if ($dashboardWidgets["profile"] ?? true)
            <section class='dashboard-panel'>
                <div class='dashboard-panel-heading'>
                    <h2>Il tuo accesso</h2>
                    <p>Informazioni sintetiche sulla sessione corrente.</p>
                </div>
                <dl class='dashboard-profile-list'>
                    <div>
                        <dt>Email</dt>
                        <dd>{{ $user?->email }}</dd>
                    </div>
                    <div>
                        <dt>Autenticazione</dt>
                        <dd>{{ $authSource }}</dd>
                    </div>
                    <div>
                        <dt>Gruppi attivi</dt>
                        <dd>{{ $groupNames->isNotEmpty() ? $groupNames->join(', ') : 'Nessun gruppo assegnato' }}</dd>
                    </div>
                </dl>
            </section>
            @endif
        </div>
        @endif
    </section>
@endsection
