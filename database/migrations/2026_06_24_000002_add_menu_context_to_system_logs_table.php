<?php

// Aggiunge area e voce di menu al registro degli eventi.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("system_logs", function (Blueprint $table) {
            $table->string("menu_area")->nullable()->after("action")->index();
            $table->string("menu_item")->nullable()->after("menu_area")->index();
        });
    }

    public function down(): void
    {
        Schema::table("system_logs", function (Blueprint $table) {
            $table->dropColumn(["menu_area", "menu_item"]);
        });
    }
};