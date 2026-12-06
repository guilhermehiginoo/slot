<?php

namespace Tests\Feature\Monitoring;

use App\Actions\Monitoring\RemoveClassMonitor;
use App\Models\{ClassGroup, Room, RoomReservation, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class ManageSlotsTest extends TestCase
{
    use RefreshDatabase;

    private User $monitor;

    private ClassGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 11, 24)->setTime(12, 0));
        $this->monitor = User::factory()->create();
        $this->group   = ClassGroup::factory()->create();
        $this->group->monitors()->attach($this->monitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now(),
        ]);
    }

    #[TestDox('Cenário: Publicar um horário')]
    public function test_monitor_publishes_a_slot(): void
    {
        $this->actingAs($this->monitor)->post(route('monitor.slots.store', $this->group), $this->data())->assertRedirect();
        $this->assertDatabaseHas('slots', ['class_group_id' => $this->group->id, 'monitor_id' => $this->monitor->id, 'capacity' => 3]);
    }

    #[TestDox('Cenário: Horários sobrepostos')]
    public function test_overlap_rejects_the_entire_series(): void
    {
        $url = route('monitor.slots.store', $this->group);
        $this->actingAs($this->monitor)->post($url, $this->data(['starts_at' => '2026-12-08T14:00', 'ends_at' => '2026-12-08T15:00']))->assertRedirect();
        $this->post($url, $this->data(['weeks' => 2]))
            ->assertSessionHasErrors(['starts_at' => 'Este horário se sobrepõe a outro horário seu']);
        $this->assertDatabaseCount('slots', 1);
    }

    #[TestDox('Cenário: Horário no passado')]
    public function test_past_slots_are_rejected(): void
    {
        $this->actingAs($this->monitor)->post(route('monitor.slots.store', $this->group), $this->data([
            'starts_at' => '2026-11-23T14:00',
            'ends_at'   => '2026-11-23T15:00',
        ]))->assertSessionHasErrors(['starts_at' => 'O horário precisa começar no futuro']);
    }

    #[TestDox('Cenário: Não é monitor')]
    public function test_other_students_cannot_publish(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student)->post(route('monitor.slots.store', $this->group), $this->data())->assertForbidden();
    }

    public function test_monitor_can_list_and_publish_a_weekly_series(): void
    {
        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data(['weeks' => 3]))
            ->assertRedirect();

        $this->assertDatabaseCount('slots', 3);
        $this->assertDatabaseHas('slots', ['starts_at' => '2026-12-15 17:00:00']);

        $this->get(route('monitor.slots.index'))->assertInertia(fn (Assert $page) => $page
            ->component('monitoring/slots/index')
            ->where('canManageSlots', true)
            ->has('groups', 1)
            ->has('slots.data', 3)
            ->where('slots.data.0.starts_at', '2026-12-15T14:00'));
    }

    #[TestDox('Cenário: Usar reserva como local de monitoria')]
    public function test_monitor_publishes_a_slot_using_own_room_reservation(): void
    {
        $room        = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);
        $reservation = $this->createReservation($room, $this->monitor);

        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data([
                'room_reservation_id' => $reservation->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('slots', [
            'monitor_id'          => $this->monitor->id,
            'room_id'             => $room->id,
            'room_reservation_id' => $reservation->id,
            'location'            => 'CIVT A204',
        ]);
    }

    #[TestDox('Cenário: Reserva deve pertencer ao monitor e cobrir o horário')]
    public function test_monitor_can_only_use_own_reservation_covering_the_slot(): void
    {
        $room               = Room::factory()->create();
        $otherUser          = User::factory()->create();
        $otherReservation   = $this->createReservation($room, $otherUser);
        $partialReservation = $this->createReservation($room, $this->monitor, '2026-12-01T14:00', '2026-12-01T15:00');

        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data([
                'room_reservation_id' => $otherReservation->id,
            ]))
            ->assertSessionHasErrors('room_reservation_id');

        $this->post(route('monitor.slots.store', $this->group), $this->data([
            'starts_at'           => '2026-12-01T14:30',
            'ends_at'             => '2026-12-01T15:30',
            'room_reservation_id' => $partialReservation->id,
        ]))->assertSessionHasErrors('room_reservation_id');

        $this->assertDatabaseCount('slots', 0);
    }

    #[TestDox('Cenário: Reserva não pode ser usada em série semanal')]
    public function test_room_reservation_cannot_be_used_for_recurring_slots(): void
    {
        $room        = Room::factory()->create();
        $reservation = $this->createReservation($room, $this->monitor);

        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data([
                'room_reservation_id' => $reservation->id,
                'weeks'               => 2,
            ]))
            ->assertSessionHasErrors('room_reservation_id');

        $this->assertDatabaseCount('slots', 0);
    }

    #[TestDox('Cenário: Cancelar horário mantém a reserva')]
    public function test_cancelling_slot_does_not_cancel_room_reservation(): void
    {
        $room        = Room::factory()->create();
        $reservation = $this->createReservation($room, $this->monitor);

        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data([
                'room_reservation_id' => $reservation->id,
            ]))
            ->assertRedirect();

        $slot = Slot::query()->sole();

        $this->delete(route('monitor.slots.destroy', $slot))
            ->assertRedirect();

        $this->assertNotNull($slot->fresh()->cancelled_at);
        $this->assertNull($reservation->fresh()->cancelled_at);

        $this->delete(route('room-reservations.destroy', $reservation))
            ->assertRedirect();

        $this->assertNotNull($reservation->fresh()->cancelled_at);
    }

    public function test_monitor_slot_page_lists_only_the_monitor_active_reservations(): void
    {
        $room        = Room::factory()->create();
        $reservation = $this->createReservation($room, $this->monitor);
        $this->createReservation($room, User::factory()->create());

        $this->actingAs($this->monitor)
            ->get(route('monitor.slots.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('reservations', 1)
                ->where('reservations.0.id', $reservation->id)
                ->where('reservations.0.room', 'CIVT ' . $room->name));
    }

    public function test_overlap_is_checked_across_classes_and_adjacent_slots_are_allowed(): void
    {
        $otherGroup = ClassGroup::factory()->create();
        $otherGroup->monitors()->attach($this->monitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now(),
        ]);

        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data())
            ->assertRedirect();

        $url = route('monitor.slots.store', $otherGroup);
        $this->post($url, $this->data(['starts_at' => '2026-12-01T14:30', 'ends_at' => '2026-12-01T15:30']))
            ->assertSessionHasErrors('starts_at');
        $this->post($url, $this->data(['starts_at' => '2026-12-01T15:00', 'ends_at' => '2026-12-01T16:00']))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('slots', 2);
    }

    public function test_only_the_owner_can_edit_and_cancel(): void
    {
        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data())
            ->assertRedirect();

        $slot    = Slot::query()->sole();
        $update  = route('monitor.slots.update', $slot);
        $destroy = route('monitor.slots.destroy', $slot);

        $this->actingAs(User::factory()->create())->patch($update, $this->data())->assertForbidden();
        $this->delete($destroy)->assertForbidden();

        $this->actingAs($this->monitor)->patch($update, $this->data(['capacity' => 5]))
            ->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('slots', ['id' => $slot->id, 'capacity' => 5]);

        $this->delete($destroy)->assertRedirect();
        $this->assertNotNull($slot->refresh()->cancelled_at);
        $this->patch($update, $this->data())->assertSessionHasErrors('starts_at');

        $this->post(route('monitor.slots.store', $this->group), $this->data())
            ->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('slots', 2);
    }

    public function test_removing_a_monitor_cancels_only_future_slots_of_that_class(): void
    {
        $this->actingAs($this->monitor)
            ->post(route('monitor.slots.store', $this->group), $this->data(['weeks' => 2]))
            ->assertRedirect();

        $this->travelTo(now()->setDate(2026, 12, 2));
        app(RemoveClassMonitor::class)->handle($this->group, $this->monitor);

        $this->assertDatabaseHas('slots', ['starts_at' => '2026-12-01 17:00:00', 'cancelled_at' => null]);
        $this->assertDatabaseMissing('slots', ['starts_at' => '2026-12-08 17:00:00', 'cancelled_at' => null]);
        $this->post(route('monitor.slots.store', $this->group), $this->data(['weeks' => 2]))->assertForbidden();
    }

    #[TestDox('Cenário: Editar horário com sala desativada preserva referência e oculta inativas das opções')]
    public function test_editing_slot_with_deactivated_room_is_allowed_while_only_active_rooms_are_offered(): void
    {
        $activeRoom   = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204', 'is_active' => true]);
        $inactiveRoom = Room::factory()->create(['building' => 'CIVT', 'name' => 'A205', 'is_active' => false]);
        $otherInact   = Room::factory()->create(['building' => 'nPITI', 'name' => '101', 'is_active' => false]);

        $slot = Slot::factory()->create([
            'class_group_id' => $this->group->id,
            'monitor_id'     => $this->monitor->id,
            'room_id'        => $inactiveRoom->id,
            'starts_at'      => '2026-12-01 17:00:00',
            'ends_at'        => '2026-12-01 18:00:00',
        ]);

        $this->actingAs($this->monitor)
            ->get(route('monitor.slots.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('rooms', 1)
                ->where('rooms.0.id', $activeRoom->id)
                ->where('slots.data.0.room.id', $inactiveRoom->id)
                ->where('slots.data.0.room.is_active', false));

        $this->actingAs($this->monitor)
            ->patch(route('monitor.slots.update', $slot), $this->data(['room_id' => $inactiveRoom->id, 'capacity' => 6]))
            ->assertSessionHasNoErrors();

        $this->assertSame($inactiveRoom->id, $slot->fresh()->room_id);
        $this->assertSame(6, $slot->fresh()->capacity);

        $this->actingAs($this->monitor)
            ->patch(route('monitor.slots.update', $slot), $this->data(['room_id' => $otherInact->id]))
            ->assertSessionHasErrors(['room_id']);
    }

    /** @param array<string, int|string|null> $overrides */
    private function data(array $overrides = []): array
    {
        return array_replace([
            'starts_at'           => '2026-12-01T14:00',
            'ends_at'             => '2026-12-01T15:00',
            'location'            => 'CIVT A204',
            'room_id'             => null,
            'room_reservation_id' => null,
            'capacity'            => 3,
        ], $overrides);
    }

    private function createReservation(Room $room, User $user, string $startsAt = '2026-12-01T14:00', string $endsAt = '2026-12-01T15:00'): RoomReservation
    {
        return RoomReservation::factory()->for($room)->for($user)->create([
            'starts_at' => CarbonImmutable::parse($startsAt, Slot::TIMEZONE)->utc(),
            'ends_at'   => CarbonImmutable::parse($endsAt, Slot::TIMEZONE)->utc(),
        ]);
    }
}
