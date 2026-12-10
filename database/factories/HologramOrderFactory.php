<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\HologramOrder;
use App\Models\HologramSize;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HologramOrder>
 */
class HologramOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->paid(),
            'hologram_size_id' => HologramSize::factory(),
            'size_name' => fn (array $attributes): string => HologramSize::find($attributes['hologram_size_id'])->name,
            'price_in_cents' => fn (array $attributes): int => HologramSize::find($attributes['hologram_size_id'])->price_in_cents,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '+31 6 12345678',
            'address_line' => fake()->streetAddress(),
            'postal_code' => '1234 AB',
            'city' => fake()->city(),
            'status' => OrderStatus::Paid,
            'payment_method' => PaymentMethod::Ideal,
            'paid_at' => now(),
        ];
    }
}
