<?php

// Crea l’archivio delle impostazioni applicative.

use App\Models\AppSetting;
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
        Schema::create("app_settings", function (Blueprint $table) {
            $table->id();
            $table->string("key")->unique();
            $table->text("value")->nullable();
            $table->timestamps();
        });

        DB::table("app_settings")->insert([
            "key" => AppSetting::AUTH_MODE_KEY,
            "value" => AppSetting::AUTH_MODE_LOCAL,
            "created_at" => now(),
            "updated_at" => now(),
        ]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        Schema::dropIfExists("app_settings");
    }
};
