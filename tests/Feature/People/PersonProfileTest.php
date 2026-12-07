<?php

namespace Tests\Feature\People;

use App\Models\{Booking, ClassGroup, Course, Slot, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class PersonProfileTest extends TestCase
{
    use RefreshDatabase;

    private ClassGroup $imd0030;

    private User $ana;

    private User $joao;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);
        $this->travelTo('2026-12-01 12:00:00');

        $this->imd0030 = ClassGroup::factory()
            ->for(Course::factory()->create(['code' => 'IMD0030', 'name' => 'Linguagem de Programação I']))
            ->create(['number' => 'T01']);

        $this->ana = User::factory()->professor()->create(['name' => 'Ana Costa']);
        $this->imd0030->professors()->attach($this->ana);

        $this->joao = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@slot.test']);
        $this->appoint($this->joao, $this->imd0030);
    }

    #[TestDox('Cenário: Perfil do monitor')]
    public function test_monitor_profile_shows_class_groups_and_bookable_slots(): void
    {
        $imd0040 = ClassGroup::factory()
            ->for(Course::factory()->create(['code' => 'IMD0040', 'name' => 'Linguagem de Programação II']))
            ->create(['number' => 'T02']);
        $this->appoint($this->joao, $imd0040);

        $later  = $this->slot($this->imd0030, '2026-12-03 19:00:00', ['capacity' => 2]);
        $sooner = $this->slot($imd0040, '2026-12-02 17:00:00', ['location' => 'Google Meet']);
        Booking::factory()->create(['slot_id' => $later->id]);

        $this->slot($this->imd0030, '2026-11-30 17:00:00');
        $this->slot($this->imd0030, '2026-12-04 17:00:00', ['cancelled_at' => now()]);
        $this->slot(ClassGroup::factory()->create(['semester' => '2026.1']), '2026-12-05 17:00:00');
        Slot::factory()->for($this->imd0030)->create(['starts_at' => '2026-12-06 17:00:00', 'ends_at' => '2026-12-06 18:00:00']);

        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('people.show', $this->joao))
            ->assertOk()
            ->assertDontSee('joao@slot.test')
            ->assertInertia(fn (Assert $page) => $page
                ->component('people/show')
                ->where('person', ['id' => $this->joao->id, 'name' => 'João Silva', 'role' => 'monitor'])
                ->where('classGroups', [
                    ['id' => $this->imd0030->id, 'number' => 'T01', 'course' => ['code' => 'IMD0030', 'name' => 'Linguagem de Programação I']],
                    ['id' => $imd0040->id, 'number' => 'T02', 'course' => ['code' => 'IMD0040', 'name' => 'Linguagem de Programação II']],
                ])
                ->where('slots.total', 2)
                ->where('slots.data.0', [
                    'id'              => $sooner->id,
                    'monitor'         => 'João Silva',
                    'class_group'     => 'IMD0040 T02',
                    'starts_at'       => '2026-12-02T14:00:00-03:00',
                    'ends_at'         => '2026-12-02T15:00:00-03:00',
                    'location'        => 'Google Meet',
                    'capacity'        => 4,
                    'remaining_seats' => 4,
                ])
                ->where('slots.data.1.id', $later->id)
                ->where('slots.data.1.remaining_seats', 1)
                ->where('canBook', true));

        $this->post(route('bookings.store', $sooner), ['subject' => 'Ponteiros'])->assertRedirect();
        $this->assertDatabaseHas('bookings', ['slot_id' => $sooner->id, 'user_id' => $student->id]);
    }

    #[TestDox('Cenário: Perfil do professor')]
    public function test_professor_profile_shows_class_groups_of_the_semester(): void
    {
        ClassGroup::factory()->create(['semester' => '2026.1'])->professors()->attach($this->ana);

        $this->actingAs(User::factory()->create())
            ->get(route('people.show', $this->ana))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('person', ['id' => $this->ana->id, 'name' => 'Ana Costa', 'role' => 'professor'])
                ->has('classGroups', 1)
                ->where('classGroups.0.course.code', 'IMD0030')
                ->where('slots', null));
    }

    #[TestDox('Cenário: Perfil de quem não é público')]
    public function test_private_profiles_are_not_found(): void
    {
        $pedro = User::factory()->create(['name' => 'Pedro Henrique']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($pedro)->get(route('people.show', $pedro))->assertNotFound();
        $this->get(route('people.show', $admin))->assertNotFound();

        ClassGroup::factory()->create(['semester' => '2026.1'])->professors()->attach(
            $oldProfessor = User::factory()->professor()->create(),
        );
        $this->get(route('people.show', $oldProfessor))->assertNotFound();
    }

    public function test_monitor_sees_own_profile_without_booking(): void
    {
        $this->slot($this->imd0030, '2026-12-02 17:00:00');

        $this->actingAs($this->joao)
            ->get(route('people.show', $this->joao))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('slots.total', 1)
                ->where('canBook', false));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('people.show', $this->joao))->assertRedirect(route('login'));
    }

    private function appoint(User $student, ClassGroup $classGroup): void
    {
        $classGroup->monitors()->attach($student, ['appointed_by' => $this->ana->id, 'appointed_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function slot(ClassGroup $classGroup, string $startsAt, array $attributes = []): Slot
    {
        return Slot::factory()->for($classGroup)->create([
            'monitor_id' => $this->joao->id,
            'starts_at'  => $startsAt,
            'ends_at'    => now()->parse($startsAt)->addHour(),
            ...$attributes,
        ]);
    }
}
