<?php

// Crea il registro degli eventi e collega la relativa voce di menu.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("system_logs", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_id")->nullable()->constrained("users")->nullOnDelete();
            $table->string("user_name")->nullable();
            $table->string("user_email")->nullable();
            $table->string("event", 40)->index();
            $table->string("action", 80)->index();
            $table->string("model_type")->nullable();
            $table->string("table_name")->nullable()->index();
            $table->string("record_id")->nullable()->index();
            $table->text("description");
            $table->json("properties")->nullable();
            $table->string("ip_address", 45)->nullable();
            $table->text("user_agent")->nullable();
            $table->timestamp("created_at")->nullable()->index();
        });

        DB::table("menu_items")
            ->where("label", "Log di sistema")
            ->update([
                "route_name" => "log-sistema.index",
                "url" => "#",
                "updated_at" => now(),
            ]);
    }

    public function down(): void
    {
        DB::table("menu_items")
            ->where("route_name", "log-sistema.index")
            ->update([
                "route_name" => null,
                "url" => "#",
                "updated_at" => now(),
            ]);

        Schema::dropIfExists("system_logs");
    }
};