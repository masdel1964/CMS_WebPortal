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
            $table->boolean('is_connected')->default(false)->index();
        });
        DB::statement('UPDATE "PRD_work_unit" SET is_connected = true WHERE id IN (SELECT work_unit_id FROM "PRD_work_unit_link")');
        Schema::drop('PRD_work_unit_link');
        DB::table('menu_items')->whereIn('route_name', ['produzione.link-macchine.index', 'link-macchina.index', 'machine-configuration.index', 'configurazione-macchine.index'])->delete();
        // Necessario per escludere intervalli sovrapposti anche tra scritture concorrenti degli agent.
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        Schema::create('PRD_work_unit_state', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_unit_id')->constrained('PRD_work_unit')->restrictOnDelete();
            $table->foreignId('state_id')->constrained('PRD_state')->restrictOnDelete();
            $table->foreignId('area_id')->constrained('PRD_area')->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->timestampTz('last_observed_at');
            $table->string('source', 20);
            $table->string('quality', 20);
            $table->boolean('is_simulated')->default(false);
            $table->uuid('source_event_id')->nullable()->unique();
            $table->timestampsTz();
            $table->index(['work_unit_id', 'started_at']);
            $table->index(['area_id', 'started_at']);
        });
        DB::statement('ALTER TABLE "PRD_work_unit_state" ADD CONSTRAINT prd_unit_state_dates_check CHECK (ended_at IS NULL OR ended_at > started_at)');
        DB::statement('ALTER TABLE "PRD_work_unit_state" ADD CONSTRAINT prd_unit_state_observation_check CHECK (last_observed_at >= started_at AND (ended_at IS NULL OR last_observed_at <= ended_at))');
        DB::statement("ALTER TABLE \"PRD_work_unit_state\" ADD CONSTRAINT prd_unit_state_source_check CHECK (source IN ('DRIVER','MANUAL','SYSTEM','SIMULATION'))");
        DB::statement("ALTER TABLE \"PRD_work_unit_state\" ADD CONSTRAINT prd_unit_state_quality_check CHECK (quality IN ('DIRECT','ESTIMATED','MISSING','SIMULATED'))");
        DB::statement("ALTER TABLE \"PRD_work_unit_state\" ADD CONSTRAINT prd_unit_state_simulation_check CHECK (is_simulated = (source = 'SIMULATION') AND is_simulated = (quality = 'SIMULATED'))");
        DB::statement('CREATE UNIQUE INDEX prd_unit_state_one_open ON "PRD_work_unit_state" (work_unit_id) WHERE ended_at IS NULL');
        DB::statement('ALTER TABLE "PRD_work_unit_state" ADD CONSTRAINT prd_unit_state_no_overlap EXCLUDE USING gist (work_unit_id WITH =, tstzrange(started_at, ended_at, \'[)\') WITH &&)');
    }

    public function down(): void
    {
        throw new RuntimeException('Migrazione non reversibile automaticamente: contiene storico e rimuove la precedente configurazione dei collegamenti.');
    }
};
