<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu_sections')->where('key', 'amministrazione')->update(['label' => 'Supervisor', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menu_sections')->where('key', 'amministrazione')->update(['label' => 'Amministrazione', 'updated_at' => now()]);
    }
};
