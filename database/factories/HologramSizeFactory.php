<?php

namespace Database\Factories;

use App\Models\HologramSize;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HologramSize>
 */
class HologramSizeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'width_cm' => fake()->numberBetween(10, 60),
            'height_cm' => fake()->numberBetween(10, 60),
            'price_in_cents' => fake()->numberBetween(100, 9000) * 100,
            'sort_order' => fake()->numberBetween(1, 100),
            'is_available' => true,
        ];
    }

    /**
     * Indicate that customers cannot choose this size.
     */
    public function unavailable(): static
    {
        return $this->state(fn (): array => [
            'is_available' => false,
        ]);
    }
}
