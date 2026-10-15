<?php

// Predispone la visibilità dei widget della dashboard.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            "dashboard.widgets.date" => "1",
            "dashboard.widgets.weather" => "1",
            "dashboard.widgets.summary" => "1",
            "dashboard.widgets.quick_actions" => "1",
            "dashboard.widgets.profile" => "1",
        ];

        foreach ($settings as $key => $value) {
            DB::table("app_settings")->updateOrInsert(
                ["key" => $key],
                ["value" => $value, "created_at" => now(), "updated_at" => now()]
            );
        }
    }

    public function down(): void
    {
        DB::table("app_settings")->whereIn("key", [
            "dashboard.widgets.date",
            "dashboard.widgets.weather",
            "dashboard.widgets.summary",
            "dashboard.widgets.quick_actions",
            "dashboard.widgets.profile",
        ])->delete();
    }
};
