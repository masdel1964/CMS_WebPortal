<?php

// Imposta i metadati iniziali della versione del portale.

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
        foreach (["portal.version" => "v1.0.0", "portal.version_date" => "2026-07-29"] as $key => $value) {
            DB::table("app_settings")->updateOrInsert(
                ["key" => $key],
                ["value" => $value, "created_at" => $now, "updated_at" => $now]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        DB::table("app_settings")->where("key", "portal.version")->update(["value" => "01.000.0004"]);
        DB::table("app_settings")->where("key", "portal.version_date")->update(["value" => "2026-07-22"]);
    }
};
