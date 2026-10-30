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
            $table->bigInteger('area_id')->nullable();
        });
        DB::statement('UPDATE "PRD_work_unit" u SET area_id = w.area_id FROM "PRD_work_center" w WHERE w.id = u.work_center_id');
        DB::statement('ALTER TABLE "PRD_work_unit" ALTER COLUMN area_id SET NOT NULL');

        Schema::table('PRD_work_center', function (Blueprint $table) {
            $table->unique(['id', 'area_id'], 'prd_work_center_id_area_unique');
        });
        Schema::table('PRD_work_unit', function (Blueprint $table) {
            $table->dropForeign(['work_center_id']);
            $table->bigInteger('work_center_id')->nullable()->change();
            $table->foreign('area_id')->references('id')->on('PRD_area')->restrictOnDelete();
            $table->index('area_id');
            // Il CdL, se presente, deve appartenere al reparto della macchina.
            $table->foreign(['work_center_id', 'area_id'], 'prd_work_unit_center_area_foreign')
                ->references(['id', 'area_id'])->on('PRD_work_center')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('PRD_work_unit')->whereNull('work_center_id')->exists()) {
            throw new RuntimeException('Assegnare un CdL a tutte le macchine prima di ripristinare il vincolo obbligatorio.');
        }
        Schema::table('PRD_work_unit', function (Blueprint $table) {
            $table->dropForeign('prd_work_unit_center_area_foreign');
            $table->dropForeign(['area_id']);
            $table->dropIndex(['area_id']);
            $table->dropColumn('area_id');
            $table->bigInteger('work_center_id')->nullable(false)->change();
            $table->foreign('work_center_id')->references('id')->on('PRD_work_center')->restrictOnDelete();
        });
        Schema::table('PRD_work_center', function (Blueprint $table) {
            $table->dropUnique('prd_work_center_id_area_unique');
        });
    }
};
