<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The day the sale happened, chosen by staff: an order may be entered a few days later.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->date('ordered_at')->nullable()->after('status')->index();
        });

        DB::table('orders')->whereNull('ordered_at')->update(['ordered_at' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['ordered_at']);
            $table->dropColumn('ordered_at');
        });
    }
};
