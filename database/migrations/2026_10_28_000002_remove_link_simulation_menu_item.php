<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu_items')->where('route_name', 'produzione.collegamenti-demo.index')->delete();
    }

    public function down(): void
    {
        $section = DB::table('menu_sections')->where('key', 'produzione')->value('id');
        if (! $section || DB::table('menu_items')->where('route_name', 'produzione.collegamenti-demo.index')->exists()) {
            return;
        }
        DB::table('menu_items')->insert([
            'menu_section_id' => $section,
            'label' => 'Simulazione collegamenti',
            'route_name' => 'produzione.collegamenti-demo.index',
            'url' => '#',
            'sort_order' => ((int) DB::table('menu_items')->where('menu_section_id', $section)->max('sort_order')) + 1,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
};
