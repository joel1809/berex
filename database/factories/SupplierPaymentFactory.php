<?php

namespace Database\Factories;

use App\Enums\TreasuryAccount;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierPayment>
 */
class SupplierPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_id' => Supplier::factory(),
            'account' => TreasuryAccount::Bank,
            'amount' => fake()->numberBetween(50000, 1000000),
            'paid_at' => today(),
        ];
    }
}
