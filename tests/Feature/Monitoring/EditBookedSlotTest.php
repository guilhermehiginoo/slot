<?php

namespace Tests\Feature\Monitoring;

use App\Models\{Booking, ClassGroup, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class EditBookedSlotTest extends TestCase
{
    use RefreshDatabase;

    private const string BLOCKED = 'Este horário já tem agendamentos e não pode ser editado. Para mudar, cancele o horário.';

    private User $monitor;

    private Slot $slot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-24 12:00:00');
        $this->monitor = User::factory()->create();
        $group         = ClassGroup::factory()->create();
        $group->monitors()->attach($this->monitor, ['appointed_by' => $this->monitor->id, 'appointed_at' => now()]);

        $this->slot = Slot::factory()->for($group)->for($this->monitor, 'monitor')->create([
            'starts_at' => '2026-12-07 17:00:00',
            'ends_at'   => '2026-12-07 19:00:00',
            'location'  => 'Sala A204',
            'capacity'  => 4,
        ]);
    }

    #[TestDox('Cenário: Horário com agendamentos não pode ser editado')]
    public function test_slots_with_bookings_cannot_be_edited(): void
    {
        Booking::factory()->count(4)->for($this->slot)->create();

        $this->actingAs($this->monitor)
            ->patch(route('monitor.slots.update', $this->slot), $this->data(['capacity' => 1]))
            ->assertSessionHasErrors(['starts_at' => self::BLOCKED]);

        $this->assertSame(4, $this->slot->fresh()->capacity);
    }

    #[TestDox('Cenário: Data e local também ficam bloqueados')]
    public function test_date_and_location_of_booked_slots_stay_the_same(): void
    {
        Booking::factory()->for($this->slot)->create();

        $this->actingAs($this->monitor)
            ->patch(route('monitor.slots.update', $this->slot), $this->data([
                'starts_at' => '2026-12-08T10:00',
                'ends_at'   => '2026-12-08T12:00',
                'location'  => 'Google Meet',
            ]))
            ->assertSessionHasErrors(['starts_at' => self::BLOCKED]);

        $slot = $this->slot->fresh();
        $this->assertSame('2026-12-07 17:00:00', $slot->starts_at->toDateTimeString());
        $this->assertSame('2026-12-07 19:00:00', $slot->ends_at->toDateTimeString());
        $this->assertSame('Sala A204', $slot->location);
    }

    #[TestDox('Cenário: Horário só com agendamentos cancelados continua editável')]
    public function test_slots_with_only_cancelled_bookings_can_be_edited(): void
    {
        Booking::factory()->count(2)->cancelled()->for($this->slot)->create();

        $this->actingAs($this->monitor)
            ->patch(route('monitor.slots.update', $this->slot), $this->data(['capacity' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->slot->fresh()->capacity);
    }

    #[TestDox('Cenário: A tela não oferece editar horário agendado')]
    public function test_the_slot_list_only_offers_edit_without_bookings(): void
    {
        Booking::factory()->for($this->slot)->create();
        Booking::factory()->cancelled()->for($this->slot)->create();
        $free = Slot::factory()->for($this->slot->classGroup)->for($this->monitor, 'monitor')->create([
            'starts_at' => '2026-12-08 17:00:00',
            'ends_at'   => '2026-12-08 19:00:00',
        ]);
        Booking::factory()->cancelled()->for($free)->create();

        $this->actingAs($this->monitor)
            ->get(route('monitor.slots.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('slots.data.0.id', $free->id)
                ->where('slots.data.0.editable', true)
                ->where('slots.data.0.booked_seats', 0)
                ->where('slots.data.1.id', $this->slot->id)
                ->where('slots.data.1.editable', false)
                ->where('slots.data.1.booked_seats', 1));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return [
            'starts_at'           => '2026-12-07T14:00',
            'ends_at'             => '2026-12-07T16:00',
            'location'            => 'Sala A204',
            'room_id'             => null,
            'room_reservation_id' => null,
            'capacity'            => 4,
            ...$overrides,
        ];
    }
}
