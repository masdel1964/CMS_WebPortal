<?php

// Predispone versione e informazioni del portale.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable("app_settings")) {
            foreach ([
                "portal.version" => "01.000.0004",
                "portal.version_date" => "2026-07-22",
            ] as $key => $value) {
                DB::table("app_settings")->updateOrInsert(
                    ["key" => $key],
                    ["value" => $value, "created_at" => $now, "updated_at" => $now]
                );
            }
        }

        if (! Schema::hasTable("menu_sections") || ! Schema::hasTable("menu_items")) {
            return;
        }

        $dashboardId = DB::table("menu_sections")->where("key", "dashboard")->value("id");
        if ($dashboardId) {
            DB::table("menu_items")->updateOrInsert(
                ["menu_section_id" => $dashboardId, "route_name" => "info.index"],
                ["label" => "Info", "url" => "#", "sort_order" => 90, "is_active" => true, "created_at" => $now, "updated_at" => $now]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable("menu_items")) {
            DB::table("menu_items")->where("route_name", "info.index")->delete();
        }
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")->whereIn("key", ["portal.version", "portal.version_date"])->delete();
        }
    }
};
