<?php

namespace App\Http\Middleware;

use App\Models\UserGroup;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    /**
     * Consente l’accesso al supervisor e agli utenti appartenenti al gruppo amministrativo.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, "Accesso riservato agli amministratori.");
        }

        if ($user->isSupervisor()) {
            return $next($request);
        }

        $groupsAvailable = Schema::hasTable("user_groups") && Schema::hasTable("user_group_user");
        $hasAdminGroup = $groupsAvailable && $user->groups()
            ->where("user_groups.key", UserGroup::SUPERVISOR_KEY)
            ->where("user_groups.is_active", true)
            ->exists();

        if (! $hasAdminGroup) {
            abort(403, "Accesso riservato agli amministratori.");
        }

        return $next($request);
    }
}
