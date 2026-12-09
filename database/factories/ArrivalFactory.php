<?php

namespace Database\Factories;

use App\Models\Arrival;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Arrival>
 */
class ArrivalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => (int) now()->format('Y'),
            'number' => fn (array $attributes): int => (int) Arrival::query()->where('year', $attributes['year'])->max('number') + 1,
            'received_at' => today()->subDays(fake()->numberBetween(1, 30)),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['closed_at' => now()]);
    }
}
