<?php

namespace Database\Factories;

use App\Enums\TreasuryAccount;
use App\Models\CashTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashTransfer>
 */
class CashTransferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_account' => TreasuryAccount::Cash,
            'to_account' => TreasuryAccount::Bank,
            'amount' => fake()->numberBetween(10000, 500000),
            'transferred_at' => today(),
            'label' => 'Versement en banque',
        ];
    }
}
