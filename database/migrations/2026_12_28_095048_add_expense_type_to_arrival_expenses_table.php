<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An arrival expense now names its type of charge (transport, taxes...).
     * It stays empty for the expenses recorded before this change, which only have a label.
     */
    public function up(): void
    {
        Schema::table('arrival_expenses', function (Blueprint $table) {
            $table->foreignId('expense_type_id')->nullable()->after('arrival_id')->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('arrival_expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('expense_type_id');
        });
    }
};
