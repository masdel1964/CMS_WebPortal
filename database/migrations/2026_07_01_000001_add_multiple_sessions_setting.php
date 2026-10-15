<?php

// Predispone la politica sulle sessioni simultanee.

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

        $exists = DB::table("app_settings")
            ->where("key", AppSetting::SESSION_MULTIPLE_ALLOWED_KEY)
            ->exists();

        if (! $exists) {
            DB::table("app_settings")->insert([
                "key" => AppSetting::SESSION_MULTIPLE_ALLOWED_KEY,
                "value" => "1",
                "created_at" => now(),
                "updated_at" => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")
            ->where("key", AppSetting::SESSION_MULTIPLE_ALLOWED_KEY)
            ->delete();
    }
};
