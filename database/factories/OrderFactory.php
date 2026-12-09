<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->bothify('CMD-TEST-#####'),
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Pending,
            'ordered_at' => today(),
            'total_amount' => 0,
        ];
    }
}
