<?php

namespace Tests\Feature\RoomReservations;

use App\Models\{ClassGroup, Room, RoomReservation, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoomReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-05 12:00', Slot::TIMEZONE));
    }

    #[TestDox('Cenário: Reserva mantém relações e persiste horário em UTC')]
    public function test_room_reservation_persists_utc_and_relations(): void
    {
        $room  = Room::factory()->create();
        $owner = User::factory()->professor()->create();
        $start = CarbonImmutable::parse('2030-01-08 14:00', Slot::TIMEZONE);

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

    #[TestDox('Cenário: Professor reserva uma sala livre')]
    public function test_professor_creates_reservation_with_utc_dates(): void
    {
        $room = Room::factory()->create();
        $user = User::factory()->professor()->create();

        $this->actingAs($user)
            ->post(route('room-reservations.store'), $this->reservationData($room))
            ->assertRedirect(route('rooms.show', [
                'room' => $room->id,
                'week' => '2026-12-07',
            ]));

        $this->assertDatabaseHas('room_reservations', [
            'room_id'   => $room->id,
            'user_id'   => $user->id,
            'starts_at' => '2026-12-08 17:00:00',
            'ends_at'   => '2026-12-08 18:00:00',
        ]);
    }

    #[TestDox('Cenário: Monitor reserva uma sala livre')]
    public function test_active_monitor_can_create_reservation(): void
    {
        $room  = Room::factory()->create();
        $user  = User::factory()->create();
        $group = ClassGroup::factory()->create();
        $group->monitors()->attach($user->id, [
            'appointed_by' => User::factory()->professor()->create()->id,
            'appointed_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('room-reservations.store'), $this->reservationData($room))
            ->assertRedirect(route('rooms.show', [
                'room' => $room->id,
                'week' => '2026-12-07',
            ]));

        $this->assertDatabaseHas('room_reservations', [
            'room_id' => $room->id,
            'user_id' => $user->id,
        ]);
    }

    #[TestDox('Cenário: Reservas sobrepostas entram em conflito')]
    public function test_overlapping_reservation_is_rejected(): void
    {
        $room = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);
        RoomReservation::factory()->for($room)->create([
            'starts_at' => $this->utc('2026-12-08T14:00'),
            'ends_at'   => $this->utc('2026-12-08T15:00'),
        ]);

        $this->actingAs(User::factory()->professor()->create())
            ->post(route('room-reservations.store'), $this->reservationData($room, [
                'starts_at' => '2026-12-08T14:30',
                'ends_at'   => '2026-12-08T15:30',
            ]))
            ->assertSessionHasErrors([
                'starts_at' => 'A CIVT A204 já está reservada neste horário',
            ]);

        $this->assertDatabaseCount('room_reservations', 1);
    }

    #[TestDox('Cenário: Reservas adjacentes são permitidas')]
    public function test_adjacent_reservation_is_allowed(): void
    {
        $room = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);
        RoomReservation::factory()->for($room)->create([
            'starts_at' => $this->utc('2026-12-08T14:00'),
            'ends_at'   => $this->utc('2026-12-08T15:00'),
        ]);

        $this->actingAs(User::factory()->professor()->create())
            ->post(route('room-reservations.store'), $this->reservationData($room, [
                'starts_at' => '2026-12-08T15:00',
                'ends_at'   => '2026-12-08T16:00',
            ]))
            ->assertRedirect(route('rooms.show', [
                'room' => $room->id,
                'week' => '2026-12-07',
            ]));

        $this->assertDatabaseCount('room_reservations', 2);
    }

    #[TestDox('Cenário: Sala inativa não pode ser reservada')]
    public function test_inactive_room_cannot_be_reserved(): void
    {
        $room = Room::factory()->create(['is_active' => false]);
        $user = User::factory()->professor()->create();

        $this->actingAs($user)
            ->post(route('room-reservations.store'), $this->reservationData($room))
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('room_reservations', 0);
    }

    #[TestDox('Cenário: Início passado ou intervalo invertido é rejeitado')]
    public function test_past_start_and_invalid_interval_are_rejected(): void
    {
        $room = Room::factory()->create();
        $user = User::factory()->professor()->create();

        $this->actingAs($user)
            ->post(route('room-reservations.store'), $this->reservationData($room, [
                'starts_at' => '2026-12-04T14:00',
                'ends_at'   => '2026-12-04T15:00',
            ]))
            ->assertSessionHasErrors([
                'starts_at' => 'O horário precisa começar no futuro',
            ]);

        $this->post(route('room-reservations.store'), $this->reservationData($room, [
            'starts_at' => '2026-12-08T15:00',
            'ends_at'   => '2026-12-08T14:00',
        ]))->assertSessionHasErrors('ends_at');

        $this->assertDatabaseCount('room_reservations', 0);
    }

    #[TestDox('Cenário: Autor cancela sua reserva')]
    public function test_owner_cancels_reservation_preserving_history(): void
    {
        $reservation = RoomReservation::factory()->for(User::factory()->professor()->create())->create([
            'starts_at' => $this->utc('2026-12-08T14:00'),
            'ends_at'   => $this->utc('2026-12-08T15:00'),
        ]);

        $this->actingAs($reservation->user)
            ->delete(route('room-reservations.destroy', $reservation))
            ->assertRedirect(route('rooms.show', [
                'room' => $reservation->room_id,
                'week' => '2026-12-07',
            ]));

        $this->assertNotNull($reservation->fresh()->cancelled_at);
        $this->assertDatabaseCount('room_reservations', 1);
    }

    #[TestDox('Cenário: Outro usuário não cancela a reserva')]
    public function test_another_user_cannot_cancel_reservation(): void
    {
        $reservation = RoomReservation::factory()->for(User::factory()->professor()->create())->create();

        $this->actingAs(User::factory()->professor()->create())
            ->delete(route('room-reservations.destroy', $reservation))
            ->assertForbidden();

        $this->assertNull($reservation->fresh()->cancelled_at);
    }

    #[TestDox('Usuário com reserva consegue excluir a própria conta')]
    public function test_user_with_reservation_can_delete_account(): void
    {
        $owner = User::factory()->professor()->create();
        RoomReservation::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertNull($owner->fresh());
        $this->assertDatabaseCount('room_reservations', 0);
    }

    #[TestDox('Cenário: Reserva vinculada a horário ativo não pode ser cancelada')]
    public function test_reservation_with_active_slot_cannot_be_cancelled(): void
    {
        $owner       = User::factory()->create();
        $reservation = RoomReservation::factory()->for($owner)->create();
        $group       = ClassGroup::factory()->create();
        Slot::factory()->create([
            'class_group_id'      => $group->id,
            'monitor_id'          => $owner->id,
            'room_id'             => $reservation->room_id,
            'room_reservation_id' => $reservation->id,
            'starts_at'           => $reservation->starts_at,
            'ends_at'             => $reservation->ends_at,
        ]);

        $this->actingAs($owner)
            ->delete(route('room-reservations.destroy', $reservation))
            ->assertSessionHasErrors('roomReservation');

        $this->assertNull($reservation->fresh()->cancelled_at);
    }

    /** @param array{room_id?: int, starts_at?: string, ends_at?: string, purpose?: string|null} $overrides */
    private function reservationData(Room $room, array $overrides = []): array
    {
        return array_replace([
            'room_id'   => $room->id,
            'starts_at' => '2026-12-08T14:00',
            'ends_at'   => '2026-12-08T15:00',
            'purpose'   => 'Orientação',
        ], $overrides);
    }

    private function utc(string $dateTime): CarbonImmutable
    {
        return CarbonImmutable::parse($dateTime, Slot::TIMEZONE)->utc();
    }
}
