<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Products sold by the roll raise a stock alert from 500 rolls left.
 * Only the former default (50) is replaced, so a threshold already set by hand is kept;
 * each product's threshold stays editable on its form.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where('unit', 'rouleau')
            ->where('alert_threshold', 50)
            ->update(['alert_threshold' => 500]);
    }

    public function down(): void
    {
        DB::table('products')
            ->where('unit', 'rouleau')
            ->where('alert_threshold', 500)
            ->update(['alert_threshold' => 50]);
    }
};
