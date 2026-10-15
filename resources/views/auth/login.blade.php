{{-- Presenta il modulo di accesso e i messaggi della sessione. --}}
@extends("layouts.guest")

@section("title", "Login")

@section("content")
    <div class="guest-card">
        <h2>Login</h2>
        @if (session('status'))
            <div role="status">{{ session('status') }}</div>
        @endif
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("login") }}">
            @csrf

            <div>
                <label for="login">Username o email</label>
                <input id="login" type="text" name="login" value="{{ old("login") }}" required autofocus autocomplete="username">
                @error("login") <span>{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
                @error("password") <span>{{ $message }}</span> @enderror
            </div>

            <div>
                <input type="checkbox" name="remember" id="remember">
                <label for="remember">Ricordami</label>
            </div>

            <button type="submit">Accedi</button>
        </form>
    </div>
@endsection
