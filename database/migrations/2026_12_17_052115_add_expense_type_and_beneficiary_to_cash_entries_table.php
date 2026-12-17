<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An expense now names its type of charge and, optionally, who it was paid to.
     * Both stay empty for receipts and for expenses recorded before this change.
     */
    public function up(): void
    {
        Schema::table('cash_entries', function (Blueprint $table) {
            $table->foreignId('expense_type_id')->nullable()->after('category')->constrained()->restrictOnDelete();
            $table->foreignId('beneficiary_id')->nullable()->after('expense_type_id')->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('beneficiary_id');
            $table->dropConstrainedForeignId('expense_type_id');
        });
    }
};
