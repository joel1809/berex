<?php

namespace Database\Seeders;

use App\Enums\CashEntryCategory;
use App\Models\ExpenseType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The types of charges taken over from the previous application (active ones only).
 * Family and personal spending is a withdrawal by the owner: it leaves the treasury without counting in the profit.
 * Safe to run again: a type whose name already exists is left untouched.
 */
class ExpenseTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach ($this->expenseTypes() as [$name, $category, $createdAt]) {
            $expenseType = ExpenseType::query()->firstOrNew(['name' => $name]);

            if ($expenseType->exists) {
                continue;
            }

            $expenseType->forceFill([
                'category' => $category,
                'is_active' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }

    /**
     * @return list<array{0: string, 1: CashEntryCategory, 2: string}>
     */
    private function expenseTypes(): array
    {
        return [
            ['Transport de marchandises', CashEntryCategory::Transport, '2026-01-29 01:04:10'],
            ['Achats marchandises', CashEntryCategory::OtherExpense, '2026-01-29 01:06:51'],
            ['Internet', CashEntryCategory::Telecom, '2026-01-29 01:07:04'],
            ['Loyer du magasin', CashEntryCategory::Rent, '2026-01-29 01:07:35'],
            ['Impôts & taxes', CashEntryCategory::Taxes, '2026-01-29 01:08:35'],
            ['Médicament papa', CashEntryCategory::OwnerWithdrawal, '2026-02-14 20:24:39'],
            ['Médicament Maman', CashEntryCategory::OwnerWithdrawal, '2026-02-14 20:25:10'],
            ['Consultation Papa', CashEntryCategory::OwnerWithdrawal, '2026-02-14 20:25:33'],
            ['Dotation mensuelle Parent', CashEntryCategory::OwnerWithdrawal, '2026-02-14 20:25:59'],
            ['Dotation Mensuelle Ariel', CashEntryCategory::OwnerWithdrawal, '2026-02-14 20:26:29'],
            ['Bonus partage parent', CashEntryCategory::OwnerWithdrawal, '2026-02-14 20:27:17'],
            ['Achat Ordinateur', CashEntryCategory::OtherExpense, '2026-02-14 20:29:13'],
            ['Salaires', CashEntryCategory::Salaries, '2026-02-14 20:54:01'],
            ['Bonus clients', CashEntryCategory::OtherExpense, '2026-02-14 20:54:57'],
            ['Ariel', CashEntryCategory::OwnerWithdrawal, '2026-03-12 01:05:13'],
            ['Charges', CashEntryCategory::OtherExpense, '2026-03-12 01:17:00'],
        ];
    }
}
