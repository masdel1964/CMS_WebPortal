<?php

// Allinea i metadati del portale alla prima release del repository CMS_WebPortal.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['portal.version' => 'v1.0.0', 'portal.version_date' => '2026-10-15'] as $key => $value) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    public function down(): void
    {
        // I metadati identificano la release e non richiedono un ripristino distruttivo.
    }
};
