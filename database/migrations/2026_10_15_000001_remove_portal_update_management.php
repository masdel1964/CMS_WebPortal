<?php

// Elimina tabella, menu e dati della gestione aggiornamenti dismessa.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')->where(function ($query) {
                $query->where('route_name', 'like', 'aggiorna-portale.%')
                    ->orWhere('url', 'like', '/aggiorna-portale%');
            })->delete();
        }

        foreach (['jobs', 'failed_jobs'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where(function ($query) {
                    $query->where('queue', 'portal-updates')
                        ->orWhere('payload', 'like', '%CheckPortalReleases%')
                        ->orWhere('payload', 'like', '%PerformPortalUpdate%');
                })->delete();
            }
        }

        foreach (['cache', 'cache_locks'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where('key', 'like', '%portal-update.%')->delete();
            }
        }

        if (Schema::hasTable('system_logs')) {
            DB::table('system_logs')->where(function ($query) {
                $query->where('table_name', 'portal_updates')
                    ->orWhere('model_type', 'App\\Models\\PortalUpdate')
                    ->orWhereIn('action', ['portal_update_queued', 'portal_rollback_queued']);
            })->delete();
        }

        Schema::dropIfExists('portal_updates');
    }

    public function down(): void
    {
        // Removed deployment history and queued operations cannot be reconstructed.
    }
};
