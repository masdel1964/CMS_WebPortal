<?php

// Predispone il testo di benvenuto personalizzato.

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
            ["key" => AppSetting::ORGANIZATION_WELCOME_TEXT_KEY],
            ["value" => "", "created_at" => now(), "updated_at" => now()]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")->where("key", AppSetting::ORGANIZATION_WELCOME_TEXT_KEY)->delete();
        }
    }
};
