<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('app_settings')->whereIn('key', ['machines.polling.interval_minutes', 'machines.polling.last_run_at'])->delete();
        DB::table('menu_items')->whereIn('route_name', [
            'produzione.link-macchine.index', 'machine-configuration.index',
            'produzione.collegamenti-demo.index', 'link-macchina.index', 'configurazione-macchine.index',
        ])->delete();
        // Soltanto job del vecchio scanner, senza interferire con stampe o altre code.
        foreach (['jobs', 'failed_jobs'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->get(['id', 'payload']) as $job) {
                $payload = json_decode($job->payload, true);
                if (($payload['displayName'] ?? null) === 'App\\Jobs\\ScanMachines'
                    || ($payload['data']['commandName'] ?? null) === 'App\\Jobs\\ScanMachines') {
                    DB::table($table)->where('id', $job->id)->delete();
                }
            }
        }
    }

    public function down(): void
    {
        // Non ripristina pianificazioni e configurazioni di acquisizione dismesse.
    }
};
