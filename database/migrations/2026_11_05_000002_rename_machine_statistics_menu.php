<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu_items')->where('route_name', 'produzione.statistiche.index')->update(['label' => 'Statistiche macchina', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'produzione.statistiche.index')->update(['label' => 'Statistiche', 'updated_at' => now()]);
    }
};
