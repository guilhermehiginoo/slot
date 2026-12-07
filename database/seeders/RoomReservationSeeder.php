<?php

namespace Database\Seeders;

use App\Models\{Room, RoomReservation, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoomReservationSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $reservations = [
            ['joao.silva@slot.test', 'nPITI', 'Sala 101', CarbonImmutable::SATURDAY, 9, 'Revisão para a prova de LP1'],
            ['monitor@slot.test', 'CIVT', 'A303', CarbonImmutable::THURSDAY, 14, 'Plantão de dúvidas de OAC'],
        ];

        foreach ($reservations as [$email, $building, $roomName, $weekday, $hour, $purpose]) {
            $monitor = User::query()->where('email', $email)->firstOrFail();

            $hasUpcomingReservation = RoomReservation::query()
                ->where('user_id', $monitor->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '>', now())
                ->exists();

            if ($hasUpcomingReservation) {
                continue;
            }

            $startsAt = CarbonImmutable::now(Slot::TIMEZONE)->next($weekday)->setTime($hour, 0);

            RoomReservation::query()->create([
                'room_id'   => Room::query()->where(['building' => $building, 'name' => $roomName])->firstOrFail()->id,
                'user_id'   => $monitor->id,
                'starts_at' => $startsAt->utc(),
                'ends_at'   => $startsAt->addHours(2)->utc(),
                'purpose'   => $purpose,
            ]);
        }
    }
}
