<?php

namespace Tests\Feature\RoomReservations;

use App\Models\{ClassGroup, Room, RoomReservation, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class SearchAvailableRoomsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 12:00', 'America/Fortaleza'));
    }

    #[TestDox('Cenário: Busca retorna somente salas livres compatíveis')]
    public function test_search_filters_building_capacity_activity_and_reservations(): void
    {
        $professor = User::factory()->professor()->create();
        $available = Room::factory()->create([
            'building'  => 'CIVT',
            'name'      => 'A204',
            'capacity'  => 12,
            'is_active' => true,
        ]);
        Room::factory()->create([
            'building' => 'CIVT',
            'name'     => 'A205',
            'capacity' => 9,
        ]);
        Room::factory()->create([
            'building' => 'NPITI',
            'name'     => '101',
            'capacity' => 20,
        ]);
        Room::factory()->create([
            'building'  => 'CIVT',
            'name'      => 'A206',
            'capacity'  => 20,
            'is_active' => false,
        ]);
        $reserved = Room::factory()->create([
            'building' => 'CIVT',
            'name'     => 'A207',
            'capacity' => 20,
        ]);
        RoomReservation::factory()->for($reserved)->create([
            'starts_at' => $this->utc('2026-12-08T14:00'),
            'ends_at'   => $this->utc('2026-12-08T15:00'),
        ]);

        $this->actingAs($professor)
            ->get(route('room-reservations.index', [
                'starts_at' => '2026-12-08T14:00',
                'ends_at'   => '2026-12-08T15:00',
                'capacity'  => 10,
                'building'  => 'CIVT',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('room-reservations/index')
                ->has('rooms.data', 1)
                ->where('rooms.data.0.id', $available->id)
                ->where('rooms.data.0.building', 'CIVT')
                ->where('filters.capacity', 10)
                ->where('filters.building', 'CIVT'));
    }

    #[TestDox('Cenário: Aluno comum não pode buscar salas')]
    public function test_student_without_active_monitor_assignment_cannot_search_or_reserve(): void
    {
        $student = User::factory()->create();
        $room    = Room::factory()->create();
        $group   = ClassGroup::factory()->create();
        $group->monitors()->attach($student->id, [
            'appointed_by' => User::factory()->professor()->create()->id,
            'appointed_at' => now(),
            'removed_at'   => now(),
        ]);

        $this->actingAs($student)
            ->get(route('room-reservations.index'))
            ->assertForbidden();

        $this->post(route('room-reservations.store'), [
            'room_id'   => $room->id,
            'starts_at' => '2026-12-08T14:00',
            'ends_at'   => '2026-12-08T15:00',
        ])->assertForbidden();

        $this->assertDatabaseCount('room_reservations', 0);
    }

    #[TestDox('Cenário: Monitor ativo pode buscar salas')]
    public function test_active_monitor_can_search_rooms(): void
    {
        $monitor = User::factory()->create();
        $group   = ClassGroup::factory()->create();
        $group->monitors()->attach($monitor->id, [
            'appointed_by' => User::factory()->professor()->create()->id,
            'appointed_at' => now(),
        ]);

        $this->actingAs($monitor)
            ->get(route('room-reservations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('room-reservations/index')
                ->has('rooms.data', 0)
                ->has('buildings'));
    }

    private function utc(string $dateTime): CarbonImmutable
    {
        return CarbonImmutable::parse($dateTime, 'America/Fortaleza')->utc();
    }
}
