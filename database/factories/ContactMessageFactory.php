<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'message' => fake()->paragraph(),
        ];
    }

    /**
     * Indicate that an admin has contacted the customer.
     */
    public function contacted(): static
    {
        return $this->state(fn (): array => [
            'read_at' => now(),
            'contacted_at' => now(),
        ]);
    }

    /**
     * Indicate that a follow-up with the customer is planned.
     */
    public function withFollowUp(?\DateTimeInterface $followUpAt = null, ?string $note = null): static
    {
        return $this->state(fn (): array => [
            'follow_up_at' => $followUpAt ?? now()->addDay()->setTime(10, 0),
            'follow_up_note' => $note ?? 'Call back about the photos',
        ]);
    }

    /**
     * Indicate that an admin has read the message.
     */
    public function read(): static
    {
        return $this->state(fn (): array => [
            'read_at' => now(),
        ]);
    }
}
