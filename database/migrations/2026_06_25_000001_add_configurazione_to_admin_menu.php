<?php

// Aggiunge la configurazione al menu amministrativo.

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

        $adminId = DB::table("menu_sections")
            ->where("key", "amministrazione")
            ->value("id");

        if (! $adminId) {
            return;
        }

        $exists = DB::table("menu_items")
            ->where("menu_section_id", $adminId)
            ->where("label", "Configurazione")
            ->exists();

        if ($exists) {
            return;
        }

        DB::table("menu_items")->insert([
            "menu_section_id" => $adminId,
            "label" => "Configurazione",
            "route_name" => null,
            "url" => "#",
            "sort_order" => 15,
            "is_active" => true,
            "created_at" => now(),
            "updated_at" => now(),
        ]);
    }

    public function down(): void
    {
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
            ->whereNull("route_name")
            ->where("url", "#")
            ->delete();
    }
};
