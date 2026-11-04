<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" DROP CONSTRAINT prd_schedule_standard_no_overlap, DROP CONSTRAINT prd_schedule_machine_no_overlap, DROP CONSTRAINT prd_schedule_validity_check');
        // Le date precedenti erano locali e la fine era inclusiva.
        DB::statement("ALTER TABLE \"PRD_work_unit_schedule\" ALTER COLUMN valid_from TYPE timestamptz(6) USING (valid_from::timestamp AT TIME ZONE 'Europe/Rome'), ALTER COLUMN valid_to TYPE timestamptz(6) USING ((valid_to + 1)::timestamp AT TIME ZONE 'Europe/Rome')");
        // Conserva tutte le versioni; soltanto l'ultima per destinatario resta aperta.
        DB::statement('WITH versions AS (
            SELECT use_standard_schedule, work_unit_id, valid_from,
                lead(valid_from) OVER (PARTITION BY use_standard_schedule, work_unit_id ORDER BY valid_from) AS next_start
            FROM "PRD_work_unit_schedule" GROUP BY use_standard_schedule, work_unit_id, valid_from
        ) UPDATE "PRD_work_unit_schedule" s SET valid_to = v.next_start
          FROM versions v WHERE s.use_standard_schedule = v.use_standard_schedule
          AND s.work_unit_id IS NOT DISTINCT FROM v.work_unit_id AND s.valid_from = v.valid_from');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_validity_check CHECK (valid_to IS NULL OR valid_to > valid_from)');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_standard_no_overlap EXCLUDE USING gist (weekday WITH =, tstzrange(valid_from, valid_to, \'[)\') WITH &&) WHERE (use_standard_schedule)');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_machine_no_overlap EXCLUDE USING gist (work_unit_id WITH =, weekday WITH =, tstzrange(valid_from, valid_to, \'[)\') WITH &&) WHERE (NOT use_standard_schedule)');
        DB::statement('CREATE UNIQUE INDEX prd_schedule_standard_active_day ON "PRD_work_unit_schedule" (weekday) WHERE use_standard_schedule AND valid_to IS NULL');
        DB::statement('CREATE UNIQUE INDEX prd_schedule_machine_active_day ON "PRD_work_unit_schedule" (work_unit_id, weekday) WHERE NOT use_standard_schedule AND valid_to IS NULL');
    }

    public function down(): void
    {
        throw new RuntimeException('Il ritorno alle sole date perderebbe le versioni salvate nello stesso giorno.');
    }
};
