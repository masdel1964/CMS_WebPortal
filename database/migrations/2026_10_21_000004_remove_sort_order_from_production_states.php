<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('PRD_state', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }

    public function down(): void
    {
        // Ripristina la struttura, senza recuperare i precedenti ordinamenti.
        Schema::table('PRD_state', function (Blueprint $table) {
            $table->integer('sort_order')->default(0);
        });
    }
};
