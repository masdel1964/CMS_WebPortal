<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $source = DB::table('menu_sections')->where('key', 'manutenzione')->first();
        if (! $source) {
            return;
        }
        $target = DB::table('menu_sections')->where('key', 'amministrazione')->first();
        if (! $target) {
            throw new RuntimeException('Area Supervisor non trovata.');
        }
        $groups = fn ($id) => DB::table('menu_section_user_group')->where('menu_section_id', $id)->orderBy('user_group_id')->pluck('user_group_id')->all();
        if ($source->is_admin_only !== $target->is_admin_only || $groups($source->id) !== $groups($target->id)) {
            throw new RuntimeException('Le autorizzazioni delle due aree non coincidono: verificare prima del trasferimento.');
        }
        $order = (int) DB::table('menu_items')->where('menu_section_id', $target->id)->max('sort_order');
        foreach (DB::table('menu_items')->where('menu_section_id', $source->id)->orderBy('sort_order')->orderBy('id')->get() as $item) {
            $order += 10;
            DB::table('menu_items')->where('id', $item->id)->update([
                'menu_section_id' => $target->id, 'sort_order' => $order, 'updated_at' => now(),
            ]);
        }
        // Elimina soltanto l'area rimasta vuota e le sue associazioni ai gruppi.
        if (DB::table('menu_items')->where('menu_section_id', $source->id)->exists()) {
            throw new RuntimeException('Area Manutenzione non vuota dopo il trasferimento.');
        }
        DB::table('menu_section_user_group')->where('menu_section_id', $source->id)->delete();
        DB::table('menu_sections')->where('id', $source->id)->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('Ripristino automatico non disponibile: le voci trasferite possono essere state personalizzate.');
    }
};
