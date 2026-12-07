<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Default subscription plans, so registration works on a fresh install (production included). */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('plans')->exists()) {
            return;
        }
        $now = now();
        DB::table('plans')->insert([
            ['name' => 'Starter', 'max_stations' => 1, 'max_users' => 3, 'monthly_price' => 30000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Business', 'max_stations' => 5, 'max_users' => 15, 'monthly_price' => 75000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Enterprise', 'max_stations' => null, 'max_users' => null, 'monthly_price' => 150000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        DB::table('plans')->whereIn('name', ['Starter', 'Business', 'Enterprise'])->delete();
    }
};
