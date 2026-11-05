<?php

// Configura rotte, middleware e gestione delle eccezioni del portale.

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\EnforceSingleUserSession;
use App\Http\Middleware\SessionInactivityTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__."/../routes/web.php",
        commands: __DIR__."/../routes/console.php",
        health: "/up",
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            SessionInactivityTimeout::class,
            EnforceSingleUserSession::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route("login"));

        $middleware->alias([
            "admin" => AdminOnly::class,
            "module" => \App\Http\Middleware\EnsureModuleActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(["supervisor_password"]);
    })->create();
