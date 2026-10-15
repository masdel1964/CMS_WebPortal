<?php

// Predispone le informazioni dell’organizzazione.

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

        $settings = [
            AppSetting::ORGANIZATION_NAME_KEY => AppSetting::DEFAULT_ORGANIZATION_NAME,
            AppSetting::ORGANIZATION_MAIL_FROM_KEY => null,
            AppSetting::ORGANIZATION_LOGO_PATH_KEY => null,
        ];

        foreach ($settings as $key => $value) {
            if (! DB::table("app_settings")->where("key", $key)->exists()) {
                DB::table("app_settings")->insert([
                    "key" => $key,
                    "value" => $value,
                    "created_at" => now(),
                    "updated_at" => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")
            ->whereIn("key", [
                AppSetting::ORGANIZATION_NAME_KEY,
                AppSetting::ORGANIZATION_MAIL_FROM_KEY,
                AppSetting::ORGANIZATION_LOGO_PATH_KEY,
            ])
            ->delete();
    }
};
