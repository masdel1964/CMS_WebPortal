<?php

// Predispone la frequenza di pulizia delle sessioni.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        $exists = DB::table("app_settings")
            ->where("key", AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY)
            ->exists();

        if (! $exists) {
            DB::table("app_settings")->insert([
                "key" => AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY,
                "value" => (string) AppSetting::DEFAULT_SESSION_PRUNE_INTERVAL_MINUTES,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")
            ->whereIn("key", [
                AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY,
                AppSetting::SESSION_PRUNE_LAST_RUN_AT_KEY,
            ])
            ->delete();
    }
};
