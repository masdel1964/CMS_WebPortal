<?php

// Predispone i parametri del servizio email.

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

        $now = now();
        $defaults = [
            AppSetting::SMTP_ENABLED_KEY => "0",
            AppSetting::SMTP_HOST_KEY => "",
            AppSetting::SMTP_PORT_KEY => "587",
            AppSetting::SMTP_SCHEME_KEY => "tls",
            AppSetting::SMTP_USERNAME_KEY => "",
            AppSetting::SMTP_PASSWORD_KEY => "",
        ];

        foreach ($defaults as $key => $value) {
            DB::table("app_settings")->updateOrInsert(
                ["key" => $key],
                ["value" => $value, "created_at" => $now, "updated_at" => $now]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable("app_settings")) {
            DB::table("app_settings")->whereIn("key", [
                AppSetting::SMTP_ENABLED_KEY,
                AppSetting::SMTP_HOST_KEY,
                AppSetting::SMTP_PORT_KEY,
                AppSetting::SMTP_SCHEME_KEY,
                AppSetting::SMTP_USERNAME_KEY,
                AppSetting::SMTP_PASSWORD_KEY,
            ])->delete();
        }
    }
};
