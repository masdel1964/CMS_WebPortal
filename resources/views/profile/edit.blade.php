{{-- Consente di modificare i dati personali e la password locale. --}}
@extends('layouts.app')

@section('title', 'Profilo personale')

@section('content')
    <div class='page-header'>
        <div>
            <h1>Profilo personale</h1>
            <p>Gestisci i dati del tuo account e aggiorna la password di accesso.</p>
    </div>
        <div class='page-count'>{{ $user->isAdmin() ? 'Amministratore' : 'Utente' }}</div>
    </div>

    @if (session('status') === 'profile-updated')
        <div class='notice notice-ok'>Profilo aggiornato.</div>
    @endif

    @if (session('status') === 'password-updated')
        <div class='notice notice-ok'>Password aggiornata.</div>
    @endif

    @if ($errors->any())
        <div class='notice notice-error'>{{ $errors->first() }}</div>
    @endif

    <div class='profile-grid'>
        <section class='profile-panel'>
            <div class='profile-panel-heading'>
                <h2>Dati account</h2>
                <p>Nome visualizzato ed email associata al profilo.</p>
            </div>

            {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
            <form method='POST' action='{{ route('profile.update') }}' class='menu-form profile-form'>
                @csrf
                @method('PATCH')

                <label>
                    Nome
                    <input type='text' name='name' value='{{ old('name', $user->name) }}' required autocomplete='name'>
                    @error('name')
                        <small class='field-error'>{{ $message }}</small>
                    @enderror
                </label>

                <label>
                    Email
                    <input type='email' name='email' value='{{ old('email', $user->email) }}' required autocomplete='username'>
                    @error('email')
                        <small class='field-error'>{{ $message }}</small>
                    @enderror
                </label>

                <div class='configuration-block-actions'>
                    <button type='submit' class='primary-action'>Salva profilo</button>
                </div>
            </form>
        </section>

        @if ($user->auth_source === \App\Models\User::AUTH_SOURCE_LOCAL)
            <section class='profile-panel'>
                <div class='profile-panel-heading'>
                    <h2>Password</h2>
                    <p>Imposta una nuova password per il tuo account locale.</p>
                </div>

                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form method='POST' action='{{ route('password.update') }}' class='menu-form profile-form'>
                    @csrf
                    @method('PUT')

                    <label>
                        Password attuale
                        <input type='password' name='current_password' autocomplete='current-password'>
                        @error('current_password', 'updatePassword')
                            <small class='field-error'>{{ $message }}</small>
                        @enderror
                    </label>

                    <label>
                        Nuova password
                        <input type='password' name='password' autocomplete='new-password'>
                        @error('password', 'updatePassword')
                            <small class='field-error'>{{ $message }}</small>
                        @enderror
                    </label>

                    <label>
                        Conferma nuova password
                        <input type='password' name='password_confirmation' autocomplete='new-password'>
                        @error('password_confirmation', 'updatePassword')
                            <small class='field-error'>{{ $message }}</small>
                        @enderror
                    </label>

                    <div class='configuration-block-actions'>
                        <button type='submit' class='primary-action'>Aggiorna password</button>
                    </div>
                </form>
            </section>
        @else
            <section class='profile-panel'>
                <div class='profile-panel-heading'>
                    <h2>Password</h2>
                    <p>Questo account usa l'autenticazione LDAP.</p>
                </div>

                <div class='notice notice-ok profile-note'>
                    La password e gestita dal dominio aziendale. Per modificarla usa gli strumenti previsti dalla rete aziendale o contatta il supporto IT.
                </div>
            </section>
        @endif    </div>
@endsection