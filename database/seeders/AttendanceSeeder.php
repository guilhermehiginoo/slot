<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, Room, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $endsAt = CarbonImmutable::now(Slot::TIMEZONE)->startOfMonth()->subDay()->setTime(15, 0);

        foreach ([['monitor@slot.test', 'T02', 'CIVT', 'A204'], ['joao.silva@slot.test', 'T01', 'nPITI', 'Sala 101']] as [$email, $number, $building, $roomName]) {
            $room    = Room::query()->where(['building' => $building, 'name' => $roomName])->firstOrFail();
            $monitor = User::query()->where('email', $email)->firstOrFail();
            $group   = ClassGroup::query()->currentSemester()->whereRelation('course', 'code', 'IMD0030')
                ->where('number', $number)->firstOrFail();
            $slot = Slot::query()->firstOrCreate([
                'class_group_id' => $group->id,
                'monitor_id'     => $monitor->id,
                'starts_at'      => $endsAt->subHour()->utc(),
                'ends_at'        => $endsAt->utc(),
            ], ['room_id' => $room->id, 'location' => "{$room->building} {$room->name}", 'capacity' => 4]);

            foreach ([['lucas.almeida@slot.test', BookingStatus::Attended], ['beatriz.lima@slot.test', BookingStatus::NoShow]] as [$studentEmail, $status]) {
                Booking::query()->firstOrCreate([
                    'slot_id' => $slot->id,
                    'user_id' => User::query()->where('email', $studentEmail)->firstOrFail()->id,
                ], ['subject' => 'Revisão da lista de exercícios.', 'status' => $status]);
            }
        }
    }
}
