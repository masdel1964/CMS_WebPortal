<?php

// Collega le voci di manutenzione alle pagine operative.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable("menu_items")) {
            return;
        }

        DB::table("menu_items")
            ->where("label", "Attivita pianificate")
            ->update([
                "route_name" => "attivita-pianificate.index",
                "url" => "#",
                "updated_at" => now(),
            ]);

        DB::table("menu_items")
            ->where("label", "Stato servizi")
            ->update([
                "route_name" => "stato-servizi.index",
                "url" => "#",
                "updated_at" => now(),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasTable("menu_items")) {
            DB::table("menu_items")
                ->whereIn("route_name", ["attivita-pianificate.index", "stato-servizi.index"])
                ->update(["route_name" => null, "url" => "#", "updated_at" => now()]);
        }
    }
};
