<?php

namespace Tests\Feature\RoomReservations;

use App\Models\{Room, RoomReservation, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoomScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 12:00', 'America/Fortaleza'));
    }

    #[TestDox('Cenário: Agenda mostra reservas da semana no fuso local sem e-mail')]
    public function test_weekly_schedule_shows_local_times_and_responsible_name_only(): void
    {
        $room        = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);
        $owner       = User::factory()->professor()->create(['name' => 'Joana Silva']);
        $reservation = RoomReservation::factory()->for($room)->for($owner)->create([
            'starts_at' => $this->utc('2026-12-08T14:00'),
            'ends_at'   => $this->utc('2026-12-08T15:00'),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('rooms.show', ['room' => $room, 'week' => '2026-12-07']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('rooms/show')
                ->where('week.start', '2026-12-07')
                ->where('week.previous', '2026-11-30')
                ->where('week.next', '2026-12-14')
                ->has('reservations', 1)
                ->where('reservations.0.id', $reservation->id)
                ->where('reservations.0.starts_at', '2026-12-08T14:00')
                ->where('reservations.0.ends_at', '2026-12-08T15:00')
                ->where('reservations.0.responsible', 'Joana Silva')
                ->where('reservations.0.is_owner', false)
                ->missing('reservations.0.email'));
    }

    #[TestDox('Cenário: Agenda omite reservas canceladas e fora da semana')]
    public function test_weekly_schedule_only_includes_active_reservations_overlapping_the_week(): void
    {
        $room = Room::factory()->create();
        RoomReservation::factory()->for($room)->create([
            'starts_at' => $this->utc('2026-12-08T14:00'),
            'ends_at'   => $this->utc('2026-12-08T15:00'),
        ]);
        RoomReservation::factory()->for($room)->create([
            'starts_at'    => $this->utc('2026-12-09T14:00'),
            'ends_at'      => $this->utc('2026-12-09T15:00'),
            'cancelled_at' => now(),
        ]);
        RoomReservation::factory()->for($room)->create([
            'starts_at' => $this->utc('2026-12-15T14:00'),
            'ends_at'   => $this->utc('2026-12-15T15:00'),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('rooms.show', ['room' => $room, 'week' => '2026-12-07']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('rooms/show')
                ->has('reservations', 1)
                ->where('week.start', '2026-12-07'));
    }

    private function utc(string $dateTime): CarbonImmutable
    {
        return CarbonImmutable::parse($dateTime, 'America/Fortaleza')->utc();
    }
}
