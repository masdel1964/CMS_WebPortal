<?php

// Crea aree e voci di menu con la struttura iniziale.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Applica le modifiche previste dalla migrazione.
     */
    public function up(): void
    {
        Schema::create("menu_sections", function (Blueprint $table) {
            $table->id();
            $table->string("key")->unique();
            $table->string("label");
            $table->unsignedInteger("sort_order")->default(0);
            $table->boolean("is_admin_only")->default(false);
            $table->boolean("is_active")->default(true);
            $table->boolean("is_system")->default(false);
            $table->timestamps();
        });

        Schema::create("menu_items", function (Blueprint $table) {
            $table->id();
            $table->foreignId("menu_section_id")->constrained("menu_sections")->cascadeOnDelete();
            $table->string("label");
            $table->string("route_name")->nullable();
            $table->string("url")->default("#");
            $table->unsignedInteger("sort_order")->default(0);
            $table->boolean("is_active")->default(true);
            $table->timestamps();
        });

        $now = now();

        $dashboardId = DB::table("menu_sections")->insertGetId([
            "key" => "dashboard",
            "is_system" => true,
            "label" => "Dashboard",
            "sort_order" => 10,
            "is_admin_only" => false,
            "is_active" => true,
            "created_at" => $now,
            "updated_at" => $now,
        ]);

        $adminId = DB::table("menu_sections")->insertGetId([
            "key" => "amministrazione",
            "is_system" => true,
            "label" => "Amministrazione",
            "sort_order" => 20,
            "is_admin_only" => true,
            "is_active" => true,
            "created_at" => $now,
            "updated_at" => $now,
        ]);

        $maintenanceId = DB::table("menu_sections")->insertGetId([
            "key" => "manutenzione",
            "is_system" => true,
            "label" => "Manutenzione",
            "sort_order" => 30,
            "is_admin_only" => true,
            "is_active" => true,
            "created_at" => $now,
            "updated_at" => $now,
        ]);

        DB::table("menu_items")->insert([
            ["menu_section_id" => $dashboardId, "label" => "Panoramica", "route_name" => "dashboard", "url" => "#", "sort_order" => 10, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Configurazione", "route_name" => "configurazione.index", "url" => "#", "sort_order" => 15, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Utenti", "route_name" => "utenti.index", "url" => "#", "sort_order" => 50, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Sessioni", "route_name" => "sessioni.index", "url" => "#", "sort_order" => 70, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Job di sistema", "route_name" => "jobs.index", "url" => "#", "sort_order" => 100, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Abilitazioni", "route_name" => "abilitazioni.index", "url" => "#", "sort_order" => 60, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Gruppi", "route_name" => "gruppi.index", "url" => "#", "sort_order" => 40, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Aree", "route_name" => "aree.index", "url" => "#", "sort_order" => 20, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $adminId, "label" => "Menu", "route_name" => "menu.index", "url" => "#", "sort_order" => 30, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $maintenanceId, "label" => "Attivita pianificate", "route_name" => null, "url" => "#", "sort_order" => 10, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $maintenanceId, "label" => "Log di sistema", "route_name" => null, "url" => "#", "sort_order" => 20, "is_active" => true, "created_at" => $now, "updated_at" => $now],
            ["menu_section_id" => $maintenanceId, "label" => "Stato servizi", "route_name" => null, "url" => "#", "sort_order" => 30, "is_active" => true, "created_at" => $now, "updated_at" => $now],
        ]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        Schema::dropIfExists("menu_items");
        Schema::dropIfExists("menu_sections");
    }
};
