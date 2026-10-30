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
        $item = DB::table('menu_items')->where('menu_section_id', $section)
            ->whereRaw('lower(trim(label)) = ?', ['link macchine'])->first();
        if ($item) {
            DB::table('menu_items')->where('id', $item->id)->update([
                'route_name' => 'produzione.link-macchine.index', 'url' => '#', 'updated_at' => now(),
            ]);
        } else {
            DB::table('menu_items')->insert([
                'menu_section_id' => $section, 'label' => 'Link macchine',
                'route_name' => 'produzione.link-macchine.index', 'url' => '#',
                'sort_order' => ((int) DB::table('menu_items')->where('menu_section_id', $section)->max('sort_order')) + 1,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'produzione.link-macchine.index')
            ->update(['route_name' => 'link-macchina.index', 'updated_at' => now()]);
    }
};
