<?php

namespace Database\Factories;

use App\Enums\RoomType;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building'  => 'CIVT',
            'floor'     => fake()->numberBetween(-1, 5),
            'name'      => fake()->unique()->bothify('??##'),
            'type'      => fake()->randomElement(RoomType::cases()),
            'capacity'  => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
