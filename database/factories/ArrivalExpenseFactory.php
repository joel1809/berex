<?php

namespace Database\Factories;

use App\Models\Arrival;
use App\Models\ArrivalExpense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArrivalExpense>
 */
class ArrivalExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'arrival_id' => Arrival::factory(),
            'label' => fake()->randomElement(['Transport', 'Dédouanement', 'Manutention']),
            'amount' => fake()->numberBetween(5000, 200000),
            'spent_at' => today(),
        ];
    }
}
