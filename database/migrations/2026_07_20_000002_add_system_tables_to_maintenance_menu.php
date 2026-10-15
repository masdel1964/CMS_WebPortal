<?php

// Aggiunge la consultazione delle tabelle di sistema.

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

        $sectionId = DB::table("menu_sections")->where("key", "manutenzione")->value("id");

        if (! $sectionId) {
            return;
        }

        DB::table("menu_items")->updateOrInsert(
            ["route_name" => "tabelle-sistema.index"],
            [
                "menu_section_id" => $sectionId,
                "label" => "Tabelle di sistema",
                "url" => "#",
                "sort_order" => 40,
                "is_active" => true,
                "created_at" => now(),
                "updated_at" => now(),
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable("menu_items")) {
            DB::table("menu_items")->where("route_name", "tabelle-sistema.index")->delete();
        }
    }
};
