<?php

namespace App\Http\Middleware;

use App\Models\AppSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SessionInactivityTimeout
{
    private const LAST_ACTIVITY_KEY = "session.last_activity_at";

    /**
     * Applica la scadenza per inattività alla sessione corrente.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || $request->user()?->isAdmin()) {
            return $next($request);
        }

        $now = time();
        $lastActivity = (int) $request->session()->get(self::LAST_ACTIVITY_KEY, $now);
        $timeoutSeconds = AppSetting::sessionTimeoutMinutes() * 60;

        if (($now - $lastActivity) > $timeoutSeconds) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route("login")
                ->withErrors(["login" => "Sessione scaduta per inattivita. Effettua nuovamente l'accesso."]);
        }

        $request->session()->put(self::LAST_ACTIVITY_KEY, $now);

        return $next($request);
    }
}
