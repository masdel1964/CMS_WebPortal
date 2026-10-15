<?php

// Predispone gruppi e abilitazioni di sistema.

use App\Models\User;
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
        Schema::table("user_groups", function (Blueprint $table) {
            if (! Schema::hasColumn("user_groups", "is_system")) {
                $table->boolean("is_system")->default(false)->after("is_active");
            }
        });

        $this->ensureSystemGroup(
            "supervisor",
            "Supervisor",
            "Gruppo di sistema per gli utenti amministratori."
        );
        $this->ensureSystemGroup(
            "generico",
            "Generico",
            "Gruppo di sistema per gli utenti generici."
        );

        $supervisorGroupId = DB::table("user_groups")->where("key", "supervisor")->value("id");
        $genericGroupId = DB::table("user_groups")->where("key", "generico")->value("id");
        $adminUserIds = DB::table("users")
            ->where("privilege_level", User::PRIVILEGE_ADMIN)
            ->pluck("id");
        $genericUserIds = DB::table("users")
            ->where("privilege_level", User::PRIVILEGE_USER)
            ->pluck("id");

        DB::table("user_group_user")->whereIn("user_group_id", [$supervisorGroupId, $genericGroupId])->delete();
        DB::table("menu_section_user_group")->where("user_group_id", $supervisorGroupId)->delete();

        foreach ($adminUserIds as $userId) {
            DB::table("user_group_user")->insert([
                "user_group_id" => $supervisorGroupId,
                "user_id" => $userId,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
        }

        foreach ($genericUserIds as $userId) {
            DB::table("user_group_user")->insert([
                "user_group_id" => $genericGroupId,
                "user_id" => $userId,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
        }

        foreach (DB::table("menu_sections")->pluck("id") as $menuSectionId) {
            DB::table("menu_section_user_group")->insert([
                "menu_section_id" => $menuSectionId,
                "user_group_id" => $supervisorGroupId,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
        }
    }

    private function ensureSystemGroup(string $key, string $name, string $description): void
    {
        $existingId = DB::table("user_groups")->where("key", $key)->value("id");

        if ($existingId) {
            DB::table("user_groups")
                ->where("id", $existingId)
                ->update([
                    "name" => $name,
                    "description" => $description,
                    "is_active" => true,
                    "is_system" => true,
                    "updated_at" => now(),
                ]);

            return;
        }

        DB::table("user_groups")->insert([
            "key" => $key,
            "name" => $name,
            "description" => $description,
            "is_active" => true,
            "is_system" => true,
            "created_at" => now(),
            "updated_at" => now(),
        ]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        DB::table("user_groups")->whereIn("key", ["supervisor", "generico"])->delete();

        Schema::table("user_groups", function (Blueprint $table) {
            if (Schema::hasColumn("user_groups", "is_system")) {
                $table->dropColumn("is_system");
            }
        });
    }
};
