<?php

namespace Database\Seeders;

use App\Models\{ClassGroup, Room, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $slots = [
            ['monitor@slot.test', 'IMD0030', 'T02', CarbonImmutable::MONDAY, 14, ['CIVT', 'A204'], 4, 3],
            ['monitor@slot.test', 'IMD0041', 'T01', CarbonImmutable::WEDNESDAY, 10, ['CIVT', 'A303'], 3, 3],
            ['joao.silva@slot.test', 'IMD0030', 'T01', CarbonImmutable::TUESDAY, 16, ['nPITI', 'Sala 101'], 5, 2],
            ['marina.santos@slot.test', 'IMD0030', 'T01', CarbonImmutable::THURSDAY, 8, 'Google Meet', 8, 2],
            ['camila.rodrigues@slot.test', 'IMD0029', 'T02', CarbonImmutable::FRIDAY, 14, ['CIVT', 'A204'], 4, 2],
        ];

        foreach ($slots as [$email, $code, $number, $weekday, $hour, $location, $capacity, $weeks]) {
            $monitor    = User::query()->where('email', $email)->firstOrFail();
            $classGroup = ClassGroup::query()
                ->whereRelation('course', 'code', $code)
                ->currentSemester()
                ->where('number', $number)
                ->firstOrFail();

            $hasUpcomingSlots = Slot::query()
                ->where('monitor_id', $monitor->id)
                ->where('class_group_id', $classGroup->id)
                ->where('starts_at', '>', now())
                ->exists();

            if ($hasUpcomingSlots) {
                continue;
            }

            $room = is_array($location)
                ? Room::query()->where(['building' => $location[0], 'name' => $location[1]])->firstOrFail()
                : null;
            $firstStart = CarbonImmutable::now(Slot::TIMEZONE)->next($weekday)->setTime($hour, 0);

            for ($week = 0; $week < $weeks; $week++) {
                $startsAt = $firstStart->addWeeks($week);

                Slot::query()->create([
                    'class_group_id' => $classGroup->id,
                    'monitor_id'     => $monitor->id,
                    'starts_at'      => $startsAt->utc(),
                    'ends_at'        => $startsAt->addHours(2)->utc(),
                    'room_id'        => $room?->id,
                    'location'       => $room === null ? $location : "{$room->building} {$room->name}",
                    'capacity'       => $capacity,
                    'cancelled_at'   => $week === $weeks - 1 && $code === 'IMD0041' ? now() : null,
                ]);
            }
        }
    }
}
