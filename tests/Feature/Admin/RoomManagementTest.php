<?php

namespace Tests\Feature\Admin;

use App\Models\{ClassGroup, Room, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Quem não é admin não acessa o catálogo')]
    public function test_only_admins_can_manage_rooms()
    {
        $this->get(route('admin.rooms.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->professor()->create())
            ->get(route('admin.rooms.index'))
            ->assertForbidden();
    }

    #[TestDox('Cenário: Admin cria uma sala')]
    public function test_admin_creates_a_room()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.rooms.store'), [
                'building' => ' CIVT ',
                'floor'    => 2,
                'name'     => ' A204 ',
                'type'     => 'classroom',
                'capacity' => 40,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseHas('rooms', [
            'building'  => 'CIVT',
            'floor'     => 2,
            'name'      => 'A204',
            'type'      => 'classroom',
            'capacity'  => 40,
            'is_active' => true,
        ]);
    }

    #[TestDox('Cenário: Prédio e nome duplicados')]
    public function test_room_key_must_be_unique()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);

        $this->actingAs($admin)
            ->post(route('admin.rooms.store'), [
                'building' => ' CIVT ',
                'floor'    => 2,
                'name'     => ' A204 ',
                'type'     => 'lab',
                'capacity' => 30,
            ])
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('rooms', 1);
    }

    #[TestDox('Cenário: Prédio e nome duplicados com caixa e acento diferentes')]
    public function test_normalized_room_key_prevents_case_and_accent_duplicates()
    {
        $admin = User::factory()->admin()->create();
        $room  = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);

        foreach ([
            ['building' => 'civt', 'name' => 'a204'],
            ['building' => ' Cívt ', 'name' => ' á204 '],
        ] as $duplicate) {
            $this->actingAs($admin)
                ->post(route('admin.rooms.store'), [
                    'building' => $duplicate['building'],
                    'floor'    => 2,
                    'name'     => $duplicate['name'],
                    'type'     => 'lab',
                    'capacity' => 30,
                ])
                ->assertSessionHasErrors(['name' => 'Já existe uma sala com este prédio e nome']);
        }

        $this->actingAs($admin)
            ->patch(route('admin.rooms.update', $room), [
                'building' => 'CIVT',
                'floor'    => 2,
                'name'     => 'A204',
                'type'     => 'classroom',
                'capacity' => 50,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('rooms', 1);
        $this->assertSame(50, $room->fresh()->capacity);
    }

    #[TestDox('Cenário: Filtrar por prédio e tipo')]
    public function test_admin_filters_rooms_by_building_and_type()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create(['building' => 'CIVT', 'name' => 'A204', 'type' => 'lab']);
        Room::factory()->create(['building' => 'CIVT', 'name' => 'A205', 'type' => 'study_room']);
        Room::factory()->create(['building' => 'nPITI', 'name' => '101', 'type' => 'lab']);

        $this->actingAs($admin)
            ->get(route('admin.rooms.index', ['building' => 'CIVT', 'type' => 'lab']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/rooms/index')
                ->has('rooms.data', 1)
                ->where('rooms.data.0.building', 'CIVT')
                ->where('rooms.data.0.type', 'lab')
                ->where('filters.building', 'CIVT')
                ->where('filters.type', 'lab'));
    }

    #[TestDox('Cenário: Filtrar por prédio')]
    public function test_admin_filters_rooms_by_building()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);
        Room::factory()->create(['building' => 'nPITI', 'name' => '101']);

        $this->actingAs($admin)
            ->get(route('admin.rooms.index', ['building' => 'CIVT']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/rooms/index')
                ->has('rooms.data', 1)
                ->where('rooms.data.0.building', 'CIVT')
                ->where('filters.building', 'CIVT')
                ->where('filters.type', null));
    }

    #[TestDox('Cenário: Filtrar por tipo oculta salas de outros tipos')]
    public function test_admin_filters_rooms_by_type()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create(['name' => 'Lab 1', 'type' => 'lab']);
        Room::factory()->create(['name' => 'Estudo 1', 'type' => 'study_room']);

        $this->actingAs($admin)
            ->get(route('admin.rooms.index', ['type' => 'lab']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/rooms/index')
                ->has('rooms.data', 1)
                ->where('rooms.data.0.type', 'lab')
                ->where('filters.type', 'lab'));
    }

    #[TestDox('Cenário: Limpar filtros volta a listar todas as salas')]
    public function test_admin_can_clear_room_filters()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create(['building' => 'CIVT', 'name' => 'A204', 'type' => 'lab']);
        Room::factory()->create(['building' => 'nPITI', 'name' => '101', 'type' => 'study_room']);

        $this->actingAs($admin)
            ->get(route('admin.rooms.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/rooms/index')
                ->has('rooms.data', 2)
                ->where('filters.building', null)
                ->where('filters.type', null));
    }

    #[TestDox('Cenário: Desativar uma sala')]
    public function test_admin_deactivates_a_room()
    {
        $admin = User::factory()->admin()->create();
        $room  = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);

        $this->actingAs($admin)
            ->delete(route('admin.rooms.activation.destroy', $room))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.rooms.index'));

        $this->assertFalse($room->fresh()->is_active);
    }

    #[TestDox('Cenário: Reativar uma sala')]
    public function test_admin_reactivates_a_room()
    {
        $admin = User::factory()->admin()->create();
        $room  = Room::factory()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->post(route('admin.rooms.activation.store', $room))
            ->assertSessionHasNoErrors();

        $this->assertTrue($room->fresh()->is_active);
    }

    #[TestDox('Cenário: Desativação preserva histórico')]
    public function test_deactivation_keeps_historical_room_references()
    {
        $admin      = User::factory()->admin()->create();
        $room       = Room::factory()->create(['building' => 'CIVT', 'name' => 'A204']);
        $classGroup = ClassGroup::factory()->create(['room_id' => $room->id]);
        $monitor    = User::factory()->professor()->create();
        $slot       = Slot::factory()->create([
            'class_group_id' => $classGroup->id,
            'monitor_id'     => $monitor->id,
            'room_id'        => $room->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.rooms.activation.destroy', $room))
            ->assertSessionHasNoErrors();

        $this->assertFalse($room->fresh()->is_active);
        $this->assertSame($room->id, $classGroup->fresh()->room_id);
        $this->assertSame($room->id, $slot->fresh()->room_id);
    }
}
