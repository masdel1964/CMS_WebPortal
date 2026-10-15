<?php

// Predispone l’account supervisor iniziale.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Applica le modifiche previste dalla migrazione.
     */
    public function up(): void
    {
        if (DB::table("users")->where("name", "supervisor")->exists()) {
            return;
        }

        DB::table("users")->insert([
            "name" => "supervisor",
            "email" => "supervisor@local",
            "email_verified_at" => now(),
            "password" => Hash::make("12345678"),
            "privilege_level" => 0,
            "created_at" => now(),
            "updated_at" => now(),
        ]);
    }

    /**
     * Annulla le modifiche previste dalla migrazione.
     */
    public function down(): void
    {
        DB::table("users")->where("name", "supervisor")->delete();
    }
};
