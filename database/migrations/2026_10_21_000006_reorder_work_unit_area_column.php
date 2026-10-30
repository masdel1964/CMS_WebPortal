<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->rebuildEmptyTable(true);
    }

    public function down(): void
    {
        $this->rebuildEmptyTable(false);
    }

    private function rebuildEmptyTable(bool $areaFirst): void
    {
        // PostgreSQL non supporta ALTER COLUMN POSITION. Nessun dato può essere eliminato.
        DB::statement('LOCK TABLE "PRD_work_unit" IN ACCESS EXCLUSIVE MODE');
        if (DB::table('PRD_work_unit')->exists()) {
            throw new RuntimeException('Riordino interrotto: PRD_work_unit deve essere vuota.');
        }
        // Senza CASCADE: eventuali dipendenze impediscono la ricostruzione.
        Schema::drop('PRD_work_unit');
        Schema::create('PRD_work_unit', function (Blueprint $table) use ($areaFirst) {
            $table->id();
            if ($areaFirst) {
                $table->bigInteger('area_id');
            }
            $table->bigInteger('work_center_id')->nullable();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('manufacturer', 150)->nullable();
            $table->string('model', 150)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->date('commissioned_on')->nullable();
            $table->date('decommissioned_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            if (! $areaFirst) {
                $table->bigInteger('area_id');
            }
            $table->index('work_center_id');
            $table->index('area_id');
            $table->foreign('area_id')->references('id')->on('PRD_area')->restrictOnDelete();
            $table->foreign(['work_center_id', 'area_id'], 'prd_work_unit_center_area_foreign')
                ->references(['id', 'area_id'])->on('PRD_work_center')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE "PRD_work_unit" ADD CONSTRAINT prd_work_unit_service_dates_check CHECK (decommissioned_on >= commissioned_on)');
    }
};
