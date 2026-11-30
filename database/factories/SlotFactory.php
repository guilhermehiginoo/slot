<?php

namespace Database\Factories;

use App\Models\{ClassGroup, Slot, User};
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Slot>
 */
class SlotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDay()->setTime(17, 0);

        return [
            'class_group_id' => ClassGroup::factory(),
            'monitor_id'     => User::factory(),
            'starts_at'      => $startsAt,
            'ends_at'        => $startsAt->addHours(2),
            'location'       => 'Sala A101',
            'capacity'       => 4,
        ];
    }
}
