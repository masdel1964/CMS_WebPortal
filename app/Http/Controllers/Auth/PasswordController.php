<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Verifica la password attuale e salva quella nuova.
     */
    public function update(Request $request): RedirectResponse
    {
        if ($request->user()?->auth_source !== User::AUTH_SOURCE_LOCAL) {
            return back()->withErrors(["password" => "La password degli utenti LDAP deve essere gestita dal dominio aziendale."], "updatePassword");
        }

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
