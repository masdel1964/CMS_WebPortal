<?php

// Predispone l’abilitazione della funzione stampe.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")->updateOrInsert(
            ["key" => AppSetting::PRINTS_ENABLED_KEY],
            ["value" => "0", "created_at" => now(), "updated_at" => now()]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")->where("key", AppSetting::PRINTS_ENABLED_KEY)->delete();
    }
};