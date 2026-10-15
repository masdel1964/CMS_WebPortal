<?php

// Elimina le vecchie impostazioni sostituite da polling in minuti e palette.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->whereIn('key', [
                'machines.polling.interval_seconds',
                'layout.color.header',
                'layout.color.navigation',
                'layout.color.accent',
                'layout.color.background',
                'layout.color.surface',
                'layout.color.text',
            ])->delete();
        }
    }

    public function down(): void
    {
        // Le impostazioni attuali usano minuti e palette, senza i vecchi valori.
    }
};
