<?php

// Predispone la connessione al database di scambio.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $settings = [
            AppSetting::EXCHANGE_DATABASE_ENABLED_KEY => "0",
            AppSetting::EXCHANGE_DATABASE_DRIVER_KEY => "pgsql",
            AppSetting::EXCHANGE_DATABASE_HOST_KEY => "",
            AppSetting::EXCHANGE_DATABASE_PORT_KEY => "",
            AppSetting::EXCHANGE_DATABASE_NAME_KEY => "",
            AppSetting::EXCHANGE_DATABASE_USERNAME_KEY => "",
            AppSetting::EXCHANGE_DATABASE_PASSWORD_KEY => "",
        ];

        foreach ($settings as $key => $value) {
            DB::table("app_settings")->updateOrInsert(
                ["key" => $key],
                ["value" => $value, "created_at" => $now, "updated_at" => $now]
            );
        }
    }

    public function down(): void
    {
        DB::table("app_settings")
            ->whereIn("key", [
                AppSetting::EXCHANGE_DATABASE_ENABLED_KEY,
                AppSetting::EXCHANGE_DATABASE_DRIVER_KEY,
                AppSetting::EXCHANGE_DATABASE_HOST_KEY,
                AppSetting::EXCHANGE_DATABASE_PORT_KEY,
                AppSetting::EXCHANGE_DATABASE_NAME_KEY,
                AppSetting::EXCHANGE_DATABASE_USERNAME_KEY,
                AppSetting::EXCHANGE_DATABASE_PASSWORD_KEY,
            ])
            ->delete();
    }
};
