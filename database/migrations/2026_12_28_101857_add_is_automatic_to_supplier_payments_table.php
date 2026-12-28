<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The payment of an arrival is now kept equal to its purchase cost by the application, even when its supplier
     * is not known. Payments entered by hand before this change stay as they are.
     */
    public function up(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->change();
            $table->boolean('is_automatic')->default(false)->after('arrival_id');
        });
    }

    /**
     * Reverse the migrations. The supplier stays optional, since payments without one may exist.
     */
    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            $table->dropColumn('is_automatic');
        });
    }
};
