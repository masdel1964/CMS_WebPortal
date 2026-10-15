<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Site;
use App\Models\UserGroup;
use App\Services\SystemLogWriter;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Mostra il modulo di registrazione.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Valida e crea l’account, assegna la sede e avvia la sessione.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'site_id' => Site::headquarters()?->id,
        ]);

        UserGroup::syncSystemGroups();

        event(new Registered($user));

        Auth::login($user);
        SystemLogWriter::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
