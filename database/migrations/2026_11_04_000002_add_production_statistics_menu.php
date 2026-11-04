<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $section = DB::table('menu_sections')->where('key', 'produzione')->value('id');
        if (! $section) {
            throw new RuntimeException('Area Produzione non trovata.');
        }
        if (! DB::table('menu_items')->where('route_name', 'produzione.statistiche.index')->exists()) {
            DB::table('menu_items')->insert([
                'menu_section_id' => $section, 'label' => 'Statistiche',
                'route_name' => 'produzione.statistiche.index', 'url' => '#',
                'sort_order' => (int) DB::table('menu_items')->where('menu_section_id', $section)->max('sort_order') + 1,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'produzione.statistiche.index')->delete();
    }
};
