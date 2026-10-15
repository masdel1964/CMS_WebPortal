<?php

// Integra l’autenticazione nel menu di configurazione.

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

        DB::table("menu_items")
            ->where("menu_section_id", $adminId)
            ->where("label", "Autenticazione")
            ->update([
                "is_active" => false,
                "updated_at" => now(),
            ]);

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
            ->where("label", "Autenticazione")
            ->update([
                "is_active" => true,
                "updated_at" => now(),
            ]);
    }
};
