{{-- Presenta la pagina iniziale pubblica del portale. --}}
@extends('layouts.guest')

@section('title', 'Benvenuto')

@section('content')
    @php
        $authMode = \App\Models\AppSetting::authMode();
        $registrationEnabled = $authMode !== \App\Models\AppSetting::AUTH_MODE_LDAP;
        $welcomeText = \App\Models\AppSetting::organizationWelcomeText();
    @endphp

    <div class="guest-card">
        <h1>Benvenuto</h1>
        @if (filled($welcomeText))
            <p class="welcome-custom-text">{{ $welcomeText }}</p>
        @endif
        <p>{{ $registrationEnabled ? "Accedi o registrati per entrare nel portale." : "Accedi con le tue credenziali LDAP per entrare nel portale." }}</p>
        <div style="margin-top:20px;">
            <a href="{{ route('login') }}">Login</a>
            @if ($registrationEnabled)
                | <a href="{{ route('register') }}">Registrati</a>
            @endif
        </div>
    </div>
@endsection
