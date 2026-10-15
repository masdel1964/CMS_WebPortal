<?php

// Crea gruppi e relazioni per utenti e aree.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Applica le modifiche previste dalla migrazione.
     */
    public function up(): void
    {
        Schema::create("user_groups", function (Blueprint $table) {
            $table->id();
            $table->string("key")->unique();
            $table->string("name");
            $table->text("description")->nullable();
            $table->boolean("is_active")->default(true);
            $table->timestamps();
        });

        Schema::create("user_group_user", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_group_id")->constrained("user_groups")->cascadeOnDelete();
            $table->foreignId("user_id")->constrained("users")->cascadeOnDelete();
            $table->timestamps();
            $table->unique(["user_group_id", "user_id"]);
        });

        Schema::create("menu_section_user_group", function (Blueprint $table) {
            $table->id();
            $table->foreignId("menu_section_id")->constrained("menu_sections")->cascadeOnDelete();
            $table->foreignId("user_group_id")->constrained("user_groups")->cascadeOnDelete();
            $table->timestamps();
            $table->unique(["menu_section_id", "user_group_id"]);
        });
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        Schema::dropIfExists("menu_section_user_group");
        Schema::dropIfExists("user_group_user");
        Schema::dropIfExists("user_groups");
    }
};
