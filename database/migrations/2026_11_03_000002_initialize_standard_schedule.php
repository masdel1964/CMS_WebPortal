<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('PRD_work_unit_schedule')->where('use_standard_schedule', true)->exists()) {
            foreach (range(1, 7) as $day) {
                DB::table('PRD_work_unit_schedule')->insert([
                    'use_standard_schedule' => true,
                    'work_unit_id' => null,
                    'weekday' => $day,
                    'available_hours' => $day <= 5 ? 24 : 0,
                    'valid_from' => '2026-11-03',
                    'description' => 'Calendario standard iniziale: 3 turni, lunedì–venerdì.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        $section = DB::table('menu_sections')->where('key', 'produzione')->value('id');
        if (! $section) {
            throw new RuntimeException('Area Produzione non trovata.');
        }
        if (! DB::table('menu_items')->where('route_name', 'produzione.calendari.index')->exists()) {
            DB::table('menu_items')->insert([
                'menu_section_id' => $section,
                'label' => 'Calendari macchina',
                'route_name' => 'produzione.calendari.index',
                'url' => '#',
                'sort_order' => (int) DB::table('menu_items')->where('menu_section_id', $section)->max('sort_order') + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Non elimina calendari che potrebbero essere stati personalizzati.
        DB::table('menu_items')->where('route_name', 'produzione.calendari.index')->delete();
    }
};
