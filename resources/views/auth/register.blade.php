{{-- Raccoglie i dati per creare un account locale. --}}
@extends('layouts.guest')

@section('title', 'Registrazione')

@section('content')
    <div class="guest-card">
        <h2>Registrazione</h2>
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div>
                <label for="name">Nome</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required>
                @error('name') <span>{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required>
                @error('email') <span>{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
                @error('password') <span>{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="password_confirmation">Conferma Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required>
            </div>

            <button type="submit">Registrati</button>
        </form>
    </div>
@endsection


