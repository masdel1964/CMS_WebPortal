<?php

// Migrazione storica della tabella aggiornamenti, eliminata dalle migrazioni successive.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("portal_updates", function (Blueprint $table) {
            $table->id();
            $table->string("action", 20);
            $table->string("status", 20)->default("pending");
            $table->string("from_version")->nullable();
            $table->string("to_version")->nullable();
            $table->string("previous_release")->nullable();
            $table->string("target_release")->nullable();
            $table->string("backup_path")->nullable();
            $table->text("message")->nullable();
            $table->longText("log")->nullable();
            $table->foreignId("requested_by_user_id")->nullable()->constrained("users")->nullOnDelete();
            $table->timestamp("started_at")->nullable();
            $table->timestamp("completed_at")->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("portal_updates");
    }
};
