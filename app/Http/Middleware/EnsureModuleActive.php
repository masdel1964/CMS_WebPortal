<?php

namespace App\Http\Middleware;

use App\Models\PortalModule;
use Closure;
use Illuminate\Http\Request;

class EnsureModuleActive
{
    public function handle(Request $request, Closure $next, string $code)
    {
        abort_unless(PortalModule::available($code), 403, 'Modulo non installato o disabilitato.');
        return $next($request);
    }
}
