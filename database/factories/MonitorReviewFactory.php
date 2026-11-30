<?php

namespace Database\Factories;

use App\Models\{ClassGroup, ClassMonitor, MonitorReview, User};
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MonitorReview> */
class MonitorReviewFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'class_monitor_id' => fn () => ClassMonitor::query()->create([
                'class_group_id' => ClassGroup::factory()->create()->id,
                'user_id'        => User::factory()->create()->id,
                'appointed_by'   => User::factory()->professor()->create()->id,
                'appointed_at'   => now(),
            ])->id,
            'month'   => now('America/Fortaleza')->format('Y-m'),
            'rating'  => fake()->numberBetween(1, 5),
            'comment' => null,
        ];
    }
}
