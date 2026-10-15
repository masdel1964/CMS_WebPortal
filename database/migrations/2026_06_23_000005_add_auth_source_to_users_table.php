<?php

// Distingue gli account locali da quelli LDAP.

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Applica le modifiche previste dalla migrazione.
     */
    public function up(): void
    {
        Schema::table("users", function (Blueprint $table) {
            if (! Schema::hasColumn("users", "auth_source")) {
                $table->string("auth_source", 20)->default(User::AUTH_SOURCE_LOCAL)->after("privilege_level");
            }
        });

        DB::table("users")
            ->whereNull("auth_source")
            ->orWhere("auth_source", "")
            ->update(["auth_source" => User::AUTH_SOURCE_LOCAL]);

        DB::table("users")
            ->where("name", User::SUPERVISOR_NAME)
            ->update(["auth_source" => User::AUTH_SOURCE_LOCAL]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        Schema::table("users", function (Blueprint $table) {
            if (Schema::hasColumn("users", "auth_source")) {
                $table->dropColumn("auth_source");
            }
        });
    }
};
