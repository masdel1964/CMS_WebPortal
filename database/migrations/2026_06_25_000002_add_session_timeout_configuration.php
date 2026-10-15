<?php

// Predispone il limite di inattività delle sessioni.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable("app_settings")) {
            $exists = DB::table("app_settings")
                ->where("key", AppSetting::SESSION_TIMEOUT_MINUTES_KEY)
                ->exists();

            if (! $exists) {
                DB::table("app_settings")->insert([
                    "key" => AppSetting::SESSION_TIMEOUT_MINUTES_KEY,
                    "value" => (string) AppSetting::DEFAULT_SESSION_TIMEOUT_MINUTES,
                    "created_at" => now(),
                    "updated_at" => now(),
                ]);
            }
        }

        if (! Schema::hasTable("menu_sections") || ! Schema::hasTable("menu_items")) {
            return;
        }

        $adminId = DB::table("menu_sections")
            ->where("key", "amministrazione")
            ->value("id");

        if (! $adminId) {
            return;
        }

        DB::table("menu_items")
            ->where("menu_section_id", $adminId)
            ->where("label", "Configurazione")
            ->update([
                "route_name" => "configurazione.index",
                "url" => "#",
                "sort_order" => 15,
                "is_active" => true,
                "updated_at" => now(),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")
                ->where("key", AppSetting::SESSION_TIMEOUT_MINUTES_KEY)
                ->delete();
        }

        if (! Schema::hasTable("menu_sections") || ! Schema::hasTable("menu_items")) {
            return;
        }

        $adminId = DB::table("menu_sections")
            ->where("key", "amministrazione")
            ->value("id");

        if (! $adminId) {
            return;
        }

        DB::table("menu_items")
            ->where("menu_section_id", $adminId)
            ->where("label", "Configurazione")
            ->update([
                "route_name" => null,
                "url" => "#",
                "updated_at" => now(),
            ]);
    }
};
