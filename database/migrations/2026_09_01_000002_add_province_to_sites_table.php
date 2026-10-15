<?php

// Aggiunge la provincia agli indirizzi degli stabilimenti.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("sites", function (Blueprint $table) {
            $table->string("province", 100)->default("")->after("postal_code");
        });
    }

    public function down(): void
    {
        Schema::table("sites", function (Blueprint $table) {
            $table->dropColumn("province");
        });
    }
};
