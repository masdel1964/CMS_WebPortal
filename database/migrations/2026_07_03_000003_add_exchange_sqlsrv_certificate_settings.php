<?php

// Predispone cifratura e verifica del certificato SQL Server.

use App\Models\AppSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $settings = [
            AppSetting::EXCHANGE_DATABASE_SQLSRV_ENCRYPT_KEY => "1",
            AppSetting::EXCHANGE_DATABASE_SQLSRV_TRUST_CERTIFICATE_KEY => "1",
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
                AppSetting::EXCHANGE_DATABASE_SQLSRV_ENCRYPT_KEY,
                AppSetting::EXCHANGE_DATABASE_SQLSRV_TRUST_CERTIFICATE_KEY,
            ])
            ->delete();
    }
};
