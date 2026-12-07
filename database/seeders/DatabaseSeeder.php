<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->demoUser(User::factory()->admin(), 'Admin', 'admin@slot.test');
        $this->demoUser(User::factory()->professor(), 'Professor', 'professor@slot.test');
        $this->demoUser(User::factory(), 'Aluno', 'student@slot.test');

        $this->call([
            RoomSeeder::class,
            CourseSeeder::class,
            ClassGroupSeeder::class,
            MonitorSeeder::class,
            SlotSeeder::class,
            RoomReservationSeeder::class,
            BookingSeeder::class,
            MonitorReviewSeeder::class,
            AttendanceSeeder::class,
            ConversationSeeder::class,
        ]);
    }

    private function demoUser(UserFactory $factory, string $name, string $email): void
    {
        if (User::query()->where('email', $email)->doesntExist()) {
            $factory->create(['name' => $name, 'email' => $email]);
        }
    }
}
