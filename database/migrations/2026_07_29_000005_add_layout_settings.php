<?php

// Predispone navigazione e impostazioni storiche dei colori.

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

        $settings = [AppSetting::LAYOUT_NAVIGATION_KEY => AppSetting::DEFAULT_LAYOUT_NAVIGATION];

        foreach (AppSetting::layoutColorKeys() as $name => $key) {
            $settings[$key] = AppSetting::DEFAULT_LAYOUT_COLORS[$name];
        }

        foreach ($settings as $key => $value) {
            DB::table("app_settings")->updateOrInsert(
                ["key" => $key],
                ["value" => $value, "created_at" => now(), "updated_at" => now()]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")->whereIn("key", array_merge(
            [AppSetting::LAYOUT_NAVIGATION_KEY],
            array_values(AppSetting::layoutColorKeys())
        ))->delete();
    }
};
