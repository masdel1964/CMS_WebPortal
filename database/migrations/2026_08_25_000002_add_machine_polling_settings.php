<?php

// Predispone i parametri di scansione periodica delle macchine.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable("app_settings")) return;
        DB::table("app_settings")->updateOrInsert(
            ["key" => AppSetting::MACHINES_POLLING_INTERVAL_MINUTES_KEY],
            ["value" => (string) AppSetting::DEFAULT_MACHINES_POLLING_INTERVAL_MINUTES, "created_at" => now(), "updated_at" => now()]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")->whereIn("key", [AppSetting::MACHINES_POLLING_INTERVAL_MINUTES_KEY, AppSetting::MACHINES_POLLING_LAST_RUN_AT_KEY])->delete();
        }
    }
};
