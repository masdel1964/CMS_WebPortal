<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Colonne calcolate e memorizzate: nessun aggiornamento richiesto agli agent.
        DB::statement('ALTER TABLE "PRD_work_unit_state"
            ADD COLUMN year smallint GENERATED ALWAYS AS (EXTRACT(YEAR FROM started_at AT TIME ZONE \'Europe/Rome\')::smallint) STORED,
            ADD COLUMN month smallint GENERATED ALWAYS AS (EXTRACT(MONTH FROM started_at AT TIME ZONE \'Europe/Rome\')::smallint) STORED,
            ADD COLUMN week smallint GENERATED ALWAYS AS (EXTRACT(WEEK FROM started_at AT TIME ZONE \'Europe/Rome\')::smallint) STORED');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE "PRD_work_unit_state" DROP COLUMN week, DROP COLUMN month, DROP COLUMN year');
    }
};
