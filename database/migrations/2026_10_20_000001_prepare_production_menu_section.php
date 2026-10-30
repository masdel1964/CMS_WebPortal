<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Predispone su installazioni nuove l'area richiesta dalle migrazioni successive.
        // Su installazioni esistenti conserva nome, posizione e abilitazioni.
        if (DB::table('menu_sections')->where('key', 'produzione')->exists()) {
            return;
        }
        $id = DB::table('menu_sections')->insertGetId([
            'key' => 'produzione', 'label' => 'Produzione', 'is_active' => true,
            'is_admin_only' => false, 'is_system' => false,
            'sort_order' => ((int) DB::table('menu_sections')->max('sort_order')) + 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $group = DB::table('user_groups')->where('key', \App\Models\UserGroup::SUPERVISOR_KEY)->value('id');
        if ($group) {
            DB::table('menu_section_user_group')->insert([
                'menu_section_id' => $id, 'user_group_id' => $group,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Non elimina un'area che può contenere personalizzazioni e abilitazioni.
    }
};
