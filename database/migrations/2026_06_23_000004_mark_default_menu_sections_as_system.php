<?php

// Identifica le aree riservate al sistema.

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
        Schema::table("menu_sections", function (Blueprint $table) {
            if (! Schema::hasColumn("menu_sections", "is_system")) {
                $table->boolean("is_system")->default(false)->after("is_active");
            }
        });

        DB::table("menu_sections")
            ->whereIn("key", ["dashboard", "amministrazione", "manutenzione"])
            ->update([
                "is_system" => true,
                "updated_at" => now(),
            ]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        Schema::table("menu_sections", function (Blueprint $table) {
            if (Schema::hasColumn("menu_sections", "is_system")) {
                $table->dropColumn("is_system");
            }
        });
    }
};
