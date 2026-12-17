<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CustomerType::Individual,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'is_active' => true,
        ];
    }

    public function clinic(): static
    {
        return $this->state(fn (): array => [
            'type' => CustomerType::Clinic,
            'name' => 'Clinique '.fake()->lastName(),
            'tax_number' => fake()->bothify('M#########??'),
        ]);
    }

    public function doctor(): static
    {
        return $this->state(fn (): array => [
            'type' => CustomerType::Doctor,
            'name' => 'Dr '.fake()->lastName(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
