<?php

// Imposta inizialmente l’autenticazione locale.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")->updateOrInsert(
                ["key" => AppSetting::AUTH_MODE_KEY],
                ["value" => AppSetting::AUTH_MODE_LOCAL, "created_at" => now(), "updated_at" => now()]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")
                ->where("key", AppSetting::AUTH_MODE_KEY)
                ->update(["value" => AppSetting::AUTH_MODE_MIXED, "updated_at" => now()]);
        }
    }
};
