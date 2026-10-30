<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('PRD_work_unit_link', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_unit_id')->unique()
                ->constrained('PRD_work_unit')->restrictOnDelete();
            $table->string('driver', 100);
            $table->jsonb('parameters')->default('{}');
            // Riservato alle credenziali cifrate dal futuro servizio applicativo.
            $table->text('credentials')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE "PRD_work_unit_link" ADD CONSTRAINT prd_work_unit_link_parameters_object_check CHECK (jsonb_typeof(parameters) = \'object\')');
    }

    public function down(): void
    {
        Schema::dropIfExists('PRD_work_unit_link');
    }
};
