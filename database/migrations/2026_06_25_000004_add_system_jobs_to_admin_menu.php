<?php

// Collega la gestione dei job al menu amministrativo.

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
            ->where("label", "Job di sistema")
            ->exists();

        if ($exists) {
            DB::table("menu_items")
                ->where("menu_section_id", $adminId)
                ->where("label", "Job di sistema")
                ->update([
                    "route_name" => "jobs.index",
                    "url" => "#",
                    "sort_order" => 100,
                    "is_active" => true,
                    "updated_at" => now(),
                ]);

            return;
        }

        DB::table("menu_items")->insert([
            "menu_section_id" => $adminId,
            "label" => "Job di sistema",
            "route_name" => "jobs.index",
            "url" => "#",
            "sort_order" => 100,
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
            ->where("label", "Job di sistema")
            ->delete();
    }
};
