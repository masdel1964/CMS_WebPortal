<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExpiredGenericSessionPruner
{
    // Elimina le sessioni inattive degli utenti generici, escludendo il supervisor.
    public function prune(): int
    {
        $expiredBefore = time() - (AppSetting::sessionTimeoutMinutes() * 60);
        $expiredGenericSessionIds = DB::table("sessions")
            ->join("users", "sessions.user_id", "=", "users.id")
            ->where("sessions.last_activity", "<", $expiredBefore)
            ->where("users.privilege_level", User::PRIVILEGE_USER)
            ->where("users.name", "!=", User::SUPERVISOR_NAME)
            ->pluck("sessions.id");

        if ($expiredGenericSessionIds->isEmpty()) {
            return 0;
        }

        return DB::table("sessions")
            ->whereIn("id", $expiredGenericSessionIds)
            ->delete();
    }
}
