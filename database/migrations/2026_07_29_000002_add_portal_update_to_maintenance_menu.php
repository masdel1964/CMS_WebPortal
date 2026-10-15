<?php

// Migrazione storica della voce aggiornamenti, rimossa dalle migrazioni successive.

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

        $maintenanceId = DB::table("menu_sections")
            ->where("key", "manutenzione")
            ->value("id");

        if (! $maintenanceId) {
            return;
        }

        $now = now();

        DB::table("menu_items")->updateOrInsert(
            ["menu_section_id" => $maintenanceId, "route_name" => "aggiorna-portale.index"],
            [
                "label" => "Aggiorna portale",
                "url" => "#",
                "sort_order" => 50,
                "is_active" => true,
                "created_at" => $now,
                "updated_at" => $now,
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable("menu_items")) {
            DB::table("menu_items")->where("route_name", "aggiorna-portale.index")->delete();
        }
    }
};
