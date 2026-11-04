<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('PRD_work_unit', function (Blueprint $table) {
            $table->boolean('use_standard_schedule')->default(true);
        });

        Schema::create('PRD_work_unit_schedule', function (Blueprint $table) {
            $table->id();
            $table->boolean('use_standard_schedule')->default(false);
            $table->foreignId('work_unit_id')->nullable()->constrained('PRD_work_unit')->restrictOnDelete();
            $table->smallInteger('weekday');
            $table->decimal('available_hours', 5, 2);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->text('description')->nullable();
            $table->timestampsTz();
            $table->index(['work_unit_id', 'weekday']);
        });

        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_target_check CHECK ((use_standard_schedule AND work_unit_id IS NULL) OR (NOT use_standard_schedule AND work_unit_id IS NOT NULL))');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_weekday_check CHECK (weekday BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_hours_check CHECK (available_hours BETWEEN 0 AND 24)');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_validity_check CHECK (valid_to IS NULL OR valid_to >= valid_from)');
        // Fine validità inclusiva; nessuna sovrapposizione per giorno e destinatario.
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_standard_no_overlap EXCLUDE USING gist (weekday WITH =, daterange(valid_from, valid_to, \'[]\') WITH &&) WHERE (use_standard_schedule)');
        DB::statement('ALTER TABLE "PRD_work_unit_schedule" ADD CONSTRAINT prd_schedule_machine_no_overlap EXCLUDE USING gist (work_unit_id WITH =, weekday WITH =, daterange(valid_from, valid_to, \'[]\') WITH &&) WHERE (NOT use_standard_schedule)');
    }

    public function down(): void
    {
        Schema::dropIfExists('PRD_work_unit_schedule');
        Schema::table('PRD_work_unit', function (Blueprint $table) {
            $table->dropColumn('use_standard_schedule');
        });
    }
};
