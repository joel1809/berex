<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\StockBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockBatch>
 */
class StockBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(20, 200);

        return [
            'product_id' => Product::factory(),
            'lot_number' => fake()->unique()->bothify('LOT-#####'),
            'expires_at' => today()->addMonths(fake()->numberBetween(6, 36)),
            'quantity_received' => $quantity,
            'quantity' => $quantity,
            'unit_cost' => fake()->numberBetween(200, 20000),
            'received_at' => today()->subDays(fake()->numberBetween(1, 60)),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => today()->subDays(10)]);
    }
}
