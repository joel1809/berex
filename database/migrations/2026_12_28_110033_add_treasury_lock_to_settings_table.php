<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The row every operation taking money out of an account locks first, so that they are checked one at a time.
     */
    public function up(): void
    {
        DB::table('settings')->insertOrIgnore(['key' => 'treasury_lock', 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->where('key', 'treasury_lock')->delete();
    }
};
