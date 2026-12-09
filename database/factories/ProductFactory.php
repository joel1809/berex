<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Products start with no stock: add lots with StockBatchFactory or StockService::receive().
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->bothify('REF-####-??'),
            'name' => fake()->words(3, true),
            'unit' => 'boîte',
            'unit_price' => fake()->numberBetween(500, 50000),
            'alert_threshold' => 10,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
