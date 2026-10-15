<?php

// Collega la consultazione delle tabelle del database di scambio.

use App\Models\UserGroup;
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

        $now = now();
        $sectionId = DB::table("menu_sections")->where("key", "prova")->value("id");

        if (! $sectionId) {
            $sectionId = DB::table("menu_sections")->insertGetId([
                "key" => "prova",
                "label" => "Prova",
                "sort_order" => 30,
                "is_admin_only" => false,
                "is_active" => true,
                "is_system" => false,
                "created_at" => $now,
                "updated_at" => $now,
            ]);
        }

        DB::table("menu_items")->updateOrInsert(
            ["route_name" => "prova.database-secondario.tabelle"],
            [
                "menu_section_id" => $sectionId,
                "label" => "Tabelle DB secondario",
                "url" => "#",
                "sort_order" => 10,
                "is_active" => true,
                "created_at" => $now,
                "updated_at" => $now,
            ]
        );

        if (Schema::hasTable("user_groups") && Schema::hasTable("menu_section_user_group")) {
            $groupIds = DB::table("user_groups")
                ->whereIn("key", [UserGroup::SUPERVISOR_KEY, UserGroup::GENERIC_KEY])
                ->pluck("id");

            foreach ($groupIds as $groupId) {
                DB::table("menu_section_user_group")->updateOrInsert(
                    ["menu_section_id" => $sectionId, "user_group_id" => $groupId],
                    ["created_at" => $now, "updated_at" => $now]
                );
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable("menu_items")) {
            return;
        }

        DB::table("menu_items")
            ->where("route_name", "prova.database-secondario.tabelle")
            ->delete();
    }
};
