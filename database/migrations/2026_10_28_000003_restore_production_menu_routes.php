<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $section = DB::table('menu_sections')->where('key', 'produzione')->value('id');
        if (! $section) {
            return;
        }
        $routes = [
            'dashboard-machines-1.index' => 'dashboard-machines.index',
            'reparti.index' => 'produzione.reparti.index',
            'macchine.index' => 'produzione.macchine.index',
            'configurazione-macchine.index' => 'machine-configuration.index',
            'stati-macchina.index' => 'produzione.stati.index',
            'centri-di-lavoro.index' => 'produzione.centri-di-lavoro.index',
        ];
        foreach ($routes as $generated => $original) {
            DB::table('menu_items')->where('menu_section_id', $section)
                ->where('route_name', $generated)
                ->where(fn ($query) => $query->whereNull('url')->orWhere('url', '#')->orWhere('url', ''))
                ->update(['route_name' => $original, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Riparazione dati: non reintroduce collegamenti errati durante il rollback.
    }
};
