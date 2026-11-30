<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\{Booking, Slot, User};
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slot_id' => Slot::factory(),
            'user_id' => User::factory(),
            'subject' => fake()->sentence(),
            'status'  => BookingStatus::Confirmed,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => BookingStatus::Cancelled]);
    }
}
