<?php

// Aggiunge le informazioni tecniche al menu amministrativo.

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

        $adminId = DB::table("menu_sections")->where("key", "amministrazione")->value("id");

        if (! $adminId) {
            return;
        }

        $now = now();

        DB::table("menu_items")->updateOrInsert(
            ["menu_section_id" => $adminId, "route_name" => "info-system.index"],
            [
                "label" => "Info system",
                "url" => "#",
                "sort_order" => 110,
                "is_active" => true,
                "created_at" => $now,
                "updated_at" => $now,
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable("menu_items")) {
            DB::table("menu_items")->where("route_name", "info-system.index")->delete();
        }
    }
};
