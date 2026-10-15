<?php

// Sposta la gestione delle stampe nella dashboard.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable("menu_sections") || ! Schema::hasTable("menu_items")) {
            return;
        }

        $dashboardId = DB::table("menu_sections")->where("key", "dashboard")->value("id");
        $adminId = DB::table("menu_sections")->where("key", "amministrazione")->value("id");

        if (! $dashboardId) {
            return;
        }

        if ($adminId) {
            DB::table("menu_items")
                ->where("menu_section_id", $adminId)
                ->where("label", "Stampe")
                ->delete();
        }

        DB::table("menu_items")->updateOrInsert(
            [
                "menu_section_id" => $dashboardId,
                "label" => "Stampe",
            ],
            [
                "route_name" => "stampe.index",
                "url" => "#",
                "sort_order" => 20,
                "is_active" => true,
                "created_at" => now(),
                "updated_at" => now(),
            ]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable("menu_sections") || ! Schema::hasTable("menu_items")) {
            return;
        }

        $dashboardId = DB::table("menu_sections")->where("key", "dashboard")->value("id");
        $adminId = DB::table("menu_sections")->where("key", "amministrazione")->value("id");

        if ($dashboardId) {
            DB::table("menu_items")
                ->where("menu_section_id", $dashboardId)
                ->where("label", "Stampe")
                ->delete();
        }

        if (! $adminId) {
            return;
        }

        DB::table("menu_items")->updateOrInsert(
            [
                "menu_section_id" => $adminId,
                "label" => "Stampe",
            ],
            [
                "route_name" => "stampe.index",
                "url" => "#",
                "sort_order" => 95,
                "is_active" => true,
                "created_at" => now(),
                "updated_at" => now(),
            ]
        );
    }
};