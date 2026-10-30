<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ITEMS = [
        'reparti' => 'Reparti',
        'centri-di-lavoro' => 'Centri di lavoro',
        'macchine' => 'Macchine e impianti',
        'stati' => 'Stati macchina',
    ];

    public function up(): void
    {
        $section = DB::table('menu_sections')->where('key', 'produzione')->value('id');
        if (! $section) {
            throw new RuntimeException('Area di menu Produzione non trovata.');
        }
        $order = (int) DB::table('menu_items')->where('menu_section_id', $section)->max('sort_order');
        foreach (self::ITEMS as $entity => $label) {
            DB::table('menu_items')->insert([
                'menu_section_id' => $section,
                'label' => $label,
                'route_name' => "produzione.$entity.index",
                'url' => '#',
                'sort_order' => ++$order,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menu_items')->whereIn('route_name', array_map(
            fn ($entity) => "produzione.$entity.index", array_keys(self::ITEMS)
        ))->delete();
    }
};
