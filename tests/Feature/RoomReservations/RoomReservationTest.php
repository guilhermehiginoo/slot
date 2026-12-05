<?php

namespace Tests\Feature\RoomReservations;

use App\Models\{Room, RoomReservation, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoomReservationTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Reserva mantém relações e persiste horário em UTC')]
    public function test_room_reservation_persists_utc_and_relations(): void
    {
        $room  = Room::factory()->create();
        $owner = User::factory()->professor()->create();
        $start = CarbonImmutable::parse('2030-01-08 14:00', 'America/Fortaleza');

        $reservation = RoomReservation::factory()
            ->for($room)
            ->for($owner)
            ->create([
                'starts_at' => $start->utc(),
                'ends_at'   => $start->addHour()->utc(),
            ])
            ->refresh();

        $this->assertSame($room->id, $reservation->room->id);
        $this->assertSame($owner->id, $reservation->user->id);
        $this->assertSame('2030-01-08 17:00:00', $reservation->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2030-01-08 18:00:00', $reservation->ends_at->utc()->format('Y-m-d H:i:s'));
        $this->assertNull($reservation->cancelled_at);
    }
}
