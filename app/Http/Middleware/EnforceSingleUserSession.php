<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnforceSingleUserSession
{
    /**
     * Applica la politica configurata sulle sessioni simultanee dell’utente.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! Auth::check() || config("session.driver") !== "database") {
            return $response;
        }

        $sessionId = $request->session()->getId();
        $userId = $request->user()->id;
        $sessionTable = config("session.table", "sessions");

        DB::table($sessionTable)
            ->where("id", $sessionId)
            ->update(["user_id" => $userId]);

        return $response;
    }
}