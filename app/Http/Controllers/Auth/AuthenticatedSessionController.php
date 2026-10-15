<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\UserGroup;
use App\Services\SystemLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    // Mostra il modulo di accesso al portale.
    public function create(): View
    {
        return view("auth.login");
    }

    // Autentica l’utente, rigenera la sessione e registra l’accesso.
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        UserGroup::syncSystemGroups();

        SystemLogWriter::login($request->user());

        $request->session()->forget("url.intended");

        return redirect()->route("dashboard");
    }

    // Registra l’uscita e invalida sessione e token CSRF.
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        SystemLogWriter::logout($user);

        Auth::guard("web")->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect("/");
    }
}