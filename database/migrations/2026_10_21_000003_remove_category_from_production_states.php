<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('PRD_state', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        // Le classificazioni precedenti non sono recuperabili dopo la rimozione.
        Schema::table('PRD_state', function (Blueprint $table) {
            $table->string('category', 30)->default('UNKNOWN');
        });
    }
};
