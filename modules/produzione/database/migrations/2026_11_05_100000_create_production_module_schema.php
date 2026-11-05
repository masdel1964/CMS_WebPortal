<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables=['PRD_area','PRD_state','PRD_work_center','PRD_work_unit','PRD_work_unit_schedule','PRD_work_unit_state'];
        $present=array_filter($tables,fn($table)=>Schema::hasTable($table));
        if ($present) throw new RuntimeException('Tabelle Produzione già presenti: installazione annullata per preservare i dati.');
        if (! Schema::hasTable('sites')) throw new RuntimeException('Anagrafica stabilimenti della base non presente.');
        DB::unprepared(file_get_contents(dirname(__DIR__).'/schema.sql'));
        $versionStartedAt=now()->format('Y-m-d H:i:s.uP');
        foreach(range(1,7) as $day) DB::table('PRD_work_unit_schedule')->insert([
            'use_standard_schedule'=>true,'weekday'=>$day,'available_hours'=>$day<=5?24:0,
            'valid_from'=>$versionStartedAt,'description'=>'Calendario standard iniziale: 3 turni, lunedì–venerdì.',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
    }

    public function down(): void
    {
        throw new RuntimeException('La disabilitazione conserva i dati; rimozione dello schema solo tramite ripristino esplicito.');
    }
};
