<?php

namespace Database\Factories;

use App\Models\{Room, RoomReservation, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomReservation>
 */
class RoomReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = CarbonImmutable::instance(now())->addWeek()->startOfHour();

        return [
            'room_id'      => Room::factory(),
            'user_id'      => User::factory(),
            'starts_at'    => $startsAt,
            'ends_at'      => $startsAt->addHour(),
            'purpose'      => fake()->optional()->sentence(4),
            'cancelled_at' => null,
        ];
    }
}
