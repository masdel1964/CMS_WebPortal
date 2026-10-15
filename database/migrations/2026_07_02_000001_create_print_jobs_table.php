<?php

// Crea l’archivio delle richieste di stampa.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("print_jobs", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_id")->nullable()->constrained()->nullOnDelete();
            $table->foreignId("downloaded_by_user_id")->nullable()->constrained("users")->nullOnDelete();
            $table->string("type");
            $table->string("title");
            $table->string("status")->index();
            $table->json("payload")->nullable();
            $table->string("file_path")->nullable();
            $table->text("error_message")->nullable();
            $table->string("requested_by_ip", 45)->nullable();
            $table->text("requested_user_agent")->nullable();
            $table->timestamp("queued_at")->nullable();
            $table->timestamp("started_at")->nullable();
            $table->timestamp("finished_at")->nullable();
            $table->timestamp("downloaded_at")->nullable();
            $table->unsignedInteger("download_count")->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("print_jobs");
    }
};
