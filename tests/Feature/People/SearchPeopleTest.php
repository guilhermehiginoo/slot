<?php

namespace Tests\Feature\People;

use App\Models\{ClassGroup, Course, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class SearchPeopleTest extends TestCase
{
    use RefreshDatabase;

    private ClassGroup $imd0030;

    private ClassGroup $imd0040;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);

        $this->imd0030 = ClassGroup::factory()->for(Course::factory()->create(['code' => 'IMD0030']))->create(['number' => 'T01']);
        $this->imd0040 = ClassGroup::factory()->for(Course::factory()->create(['code' => 'IMD0040']))->create(['number' => 'T01']);

        $this->ana = User::factory()->professor()->create(['name' => 'Ana Costa']);
        $this->imd0030->professors()->attach($this->ana);
    }

    #[TestDox('Cenário: Buscar um monitor')]
    public function test_finds_a_monitor_by_name_ignoring_accents(): void
    {
        $joao = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@slot.test']);
        $this->appoint($joao, $this->imd0030);
        $this->appoint($joao, $this->imd0040);
        $this->appoint(User::factory()->create(['name' => 'Marina Santos']), $this->imd0030);

        $this->actingAs(User::factory()->create())
            ->get(route('people.index', ['search' => 'JOAO']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('people/index')
                ->has('people.data', 1)
                ->where('people.data.0', [
                    'id'      => $joao->id,
                    'name'    => 'João Silva',
                    'role'    => 'monitor',
                    'courses' => ['IMD0030', 'IMD0040'],
                ])
                ->where('filters', ['search' => 'JOAO', 'role' => null]));
    }

    #[TestDox('Cenário: Filtrar por papel')]
    public function test_filters_by_role(): void
    {
        $joao = User::factory()->create(['name' => 'João Silva']);
        $this->appoint($joao, $this->imd0030);

        $this->actingAs(User::factory()->create())
            ->get(route('people.index', ['role' => 'professor']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('people.data', 1)
                ->where('people.data.0.id', $this->ana->id)
                ->where('people.data.0.role', 'professor')
                ->where('people.data.0.courses', ['IMD0030'])
                ->where('filters.role', 'professor'));

        $this->get(route('people.index', ['role' => 'monitor']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('people.data', 1)
                ->where('people.data.0.id', $joao->id));

        $this->get(route('people.index', ['role' => 'admin']))
            ->assertSessionHasErrors('role');
    }

    #[TestDox('Cenário: Busca sem termo')]
    public function test_lists_everyone_alphabetically_without_search(): void
    {
        $joao = User::factory()->create(['name' => 'João Silva']);
        $this->appoint($joao, $this->imd0030);

        $this->actingAs(User::factory()->create())
            ->get(route('people.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('people.total', 2)
                ->where('people.data.0.name', 'Ana Costa')
                ->where('people.data.1.name', 'João Silva')
                ->where('filters', ['search' => null, 'role' => null]));
    }

    #[TestDox('Cenário: Alunos que não são monitores')]
    public function test_hides_people_outside_the_directory(): void
    {
        User::factory()->create(['name' => 'Pedro Aluno']);
        User::factory()->admin()->create(['name' => 'Pedro Admin']);

        $removed = User::factory()->create(['name' => 'Pedro Ex-monitor']);
        $this->appoint($removed, $this->imd0030, ['removed_at' => now()]);

        $pastGroup = ClassGroup::factory()->create(['semester' => '2026.1']);
        $pastGroup->professors()->attach(User::factory()->professor()->create(['name' => 'Pedro Professor Antigo']));
        $this->appoint(User::factory()->create(['name' => 'Pedro Monitor Antigo']), $pastGroup);

        $archived = ClassGroup::factory()->for(Course::factory()->archived())->create();
        $archived->professors()->attach(User::factory()->professor()->create(['name' => 'Pedro Arquivado']));

        $this->actingAs(User::factory()->create())
            ->get(route('people.index', ['search' => 'pedro']))
            ->assertInertia(fn (Assert $page) => $page->where('people.total', 0));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('people.index'))->assertRedirect(route('login'));
    }

    public function test_renaming_keeps_the_name_searchable(): void
    {
        $this->ana->update(['name' => 'Ánâ Pereira']);

        $this->actingAs(User::factory()->create())
            ->get(route('people.index', ['search' => 'ana pereira']))
            ->assertInertia(fn (Assert $page) => $page->where('people.total', 1));
    }

    /**
     * @param  array<string, mixed>  $pivot
     */
    private function appoint(User $student, ClassGroup $classGroup, array $pivot = []): void
    {
        $classGroup->monitors()->attach($student, ['appointed_by' => $this->ana->id, 'appointed_at' => now(), ...$pivot]);
    }
}
