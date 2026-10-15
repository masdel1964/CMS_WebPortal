<?php

// Collega la configurazione macchine alla dashboard prevista dalla migrazione.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable("menu_sections") || !Schema::hasTable("menu_items")) return;
        $dashboardId = DB::table("menu_sections")->where("key", "dashboard_prod")->value("id");
        if (!$dashboardId) return;
        DB::table("menu_items")->updateOrInsert(
            ["menu_section_id" => $dashboardId, "route_name" => "machine-configuration.index"],
            ["label" => "Configurazione macchine", "url" => "#", "sort_order" => 30, "is_active" => true, "created_at" => now(), "updated_at" => now()]
        );
    }
    public function down(): void {
        if (Schema::hasTable("menu_items")) DB::table("menu_items")->where("route_name", "machine-configuration.index")->delete();
    }
};
