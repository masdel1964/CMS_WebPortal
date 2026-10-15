<?php

// Aggiunge il livello di privilegio agli utenti.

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
        Schema::table("users", function (Blueprint $table) {
            $table->unsignedTinyInteger("privilege_level")->default(1)->after("remember_token");
        });

        DB::table("users")->update(["privilege_level" => 0]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        Schema::table("users", function (Blueprint $table) {
            $table->dropColumn("privilege_level");
        });
    }
};
