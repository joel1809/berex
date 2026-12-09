<?php

namespace Database\Factories;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Models\CashEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashEntry>
 */
class CashEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => CashEntryCategory::Rent,
            'account' => TreasuryAccount::Cash,
            'label' => fake()->sentence(3),
            'amount' => fake()->numberBetween(5000, 200000),
            'entry_date' => today(),
        ];
    }

    public function income(CashEntryCategory $category = CashEntryCategory::OtherIncome): static
    {
        return $this->state(fn (): array => ['category' => $category]);
    }
}
