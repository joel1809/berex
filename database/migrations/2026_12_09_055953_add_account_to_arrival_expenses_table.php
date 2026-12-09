<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arrival expenses are paid from one of the treasury accounts; existing ones are assumed paid in cash.
     */
    public function up(): void
    {
        Schema::table('arrival_expenses', function (Blueprint $table) {
            $table->string('account', 20)->default('caisse')->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('arrival_expenses', function (Blueprint $table) {
            $table->dropColumn('account');
        });
    }
};
