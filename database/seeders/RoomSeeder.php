<?php

namespace Database\Seeders;

use App\Enums\RoomType;
use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            ['CIVT', 2, 'A204', RoomType::Classroom, 40],
            ['CIVT', 3, 'A303', RoomType::Lab, 30],
            ['nPITI', 1, 'Sala 101', RoomType::StudyRoom, 20],
            ['BioME', 1, 'Auditório', RoomType::Auditorium, 120],
        ];

        foreach ($rooms as [$building, $floor, $name, $type, $capacity]) {
            Room::query()->firstOrCreate(
                ['building' => $building, 'name' => $name],
                ['floor' => $floor, 'type' => $type, 'capacity' => $capacity, 'is_active' => true],
            );
        }
    }
}
