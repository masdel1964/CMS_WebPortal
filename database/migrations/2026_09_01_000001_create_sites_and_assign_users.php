<?php

// Crea gli stabilimenti, la sede principale e le assegnazioni degli utenti.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("sites", function (Blueprint $table) {
            $table->id();
            $table->string("name");
            $table->string("street");
            $table->string("city", 120);
            $table->string("postal_code", 10);
            $table->decimal("latitude", 10, 7);
            $table->decimal("longitude", 10, 7);
            $table->boolean("is_headquarters")->default(false)->index();
            $table->timestamps();
        });

        $now = now();
        $headquartersId = DB::table("sites")->insertGetId([
            "name" => config("services.weather.location", "Sede principale"),
            "street" => "Da configurare",
            "city" => config("services.weather.location", "Roma"),
            "postal_code" => "00000",
            "latitude" => config("services.weather.latitude", 41.9028),
            "longitude" => config("services.weather.longitude", 12.4964),
            "is_headquarters" => true,
            "created_at" => $now,
            "updated_at" => $now,
        ]);

        Schema::table("users", function (Blueprint $table) {
            $table->foreignId("site_id")->nullable()->after("id")->constrained("sites")->restrictOnDelete();
        });
        DB::table("users")->update(["site_id" => $headquartersId]);

        $adminId = DB::table("menu_sections")->where("key", "amministrazione")->value("id");
        if ($adminId) {
            DB::table("menu_items")->updateOrInsert(
                ["menu_section_id" => $adminId, "route_name" => "stabilimenti.index"],
                ["label" => "Stabilimenti", "url" => "#", "sort_order" => 45, "is_active" => true, "created_at" => $now, "updated_at" => $now]
            );
        }
    }

    public function down(): void
    {
        DB::table("menu_items")->where("route_name", "stabilimenti.index")->delete();
        Schema::table("users", fn (Blueprint $table) => $table->dropConstrainedForeignId("site_id"));
        Schema::dropIfExists("sites");
    }
};
