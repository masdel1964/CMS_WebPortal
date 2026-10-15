<?php

// Riordina il collegamento al database di scambio.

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

        $sectionId = Schema::hasTable("menu_sections")
            ? DB::table("menu_sections")->where("key", "prova")->value("id")
            : null;

        DB::table("menu_items")
            ->where("route_name", "prova.database-secondario.tabelle")
            ->delete();

        if ($sectionId
            && ! DB::table("menu_items")->where("menu_section_id", $sectionId)->exists()
            && Schema::hasTable("menu_section_user_group")) {
            DB::table("menu_section_user_group")->where("menu_section_id", $sectionId)->delete();
            DB::table("menu_sections")->where("id", $sectionId)->delete();
        }
    }

    public function down(): void
    {
        //
    }
};
