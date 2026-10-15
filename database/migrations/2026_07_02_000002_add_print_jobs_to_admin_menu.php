<?php

// Introduce la voce di gestione delle stampe.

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

        $dashboardId = DB::table("menu_sections")
            ->where("key", "dashboard")
            ->value("id");

        if (! $dashboardId) {
            return;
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

        $dashboardId = DB::table("menu_sections")
            ->where("key", "dashboard")
            ->value("id");

        if (! $dashboardId) {
            return;
        }

        DB::table("menu_items")
            ->where("menu_section_id", $dashboardId)
            ->where("label", "Stampe")
            ->delete();
    }
};
