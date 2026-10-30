<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('PRD_area', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->unique(['site_id', 'code']);
        });

        Schema::create('PRD_work_center', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('PRD_area')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->unique(['area_id', 'code']);
        });

        Schema::create('PRD_work_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_center_id')->constrained('PRD_work_center')->restrictOnDelete();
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
            $table->index('work_center_id');
        });

        DB::statement('ALTER TABLE "PRD_work_unit" ADD CONSTRAINT prd_work_unit_service_dates_check CHECK (decommissioned_on >= commissioned_on)');

        Schema::create('PRD_state', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('category', 30);
            $table->string('color', 7)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE "PRD_state" ADD CONSTRAINT prd_state_color_check CHECK (color IS NULL OR color ~ \'^#[0-9A-Fa-f]{6}$\')');
    }

    public function down(): void
    {
        Schema::dropIfExists('PRD_state');
        Schema::dropIfExists('PRD_work_unit');
        Schema::dropIfExists('PRD_work_center');
        Schema::dropIfExists('PRD_area');
    }
};
