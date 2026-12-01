<?php

namespace Tests\Feature\Monitoring;

use App\Enums\MonitorApplicationStatus;
use App\Models\{ClassGroup, Course, MonitorApplication, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class ApplyForMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private ClassGroup $t01;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);

        $this->ana = User::factory()->professor()->create(['name' => 'Ana Costa']);
        $this->t01 = ClassGroup::factory()
            ->for(Course::factory()->create(['code' => 'IMD0030']))
            ->create(['number' => 'T01']);
        $this->t01->professors()->attach($this->ana);
    }

    #[TestDox('Cenário: Aluno envia uma solicitação')]
    public function test_student_applies_and_professors_see_it(): void
    {
        $joao = User::factory()->create(['name' => 'João Silva']);

        $this->actingAs($joao)
            ->from(route('courses.show', 'IMD0030'))
            ->post(route('class-groups.applications.store', $this->t01), ['message' => 'Tirei 10 em LP1.'])
            ->assertRedirect(route('courses.show', 'IMD0030'))
            ->assertSessionHasNoErrors();

        $application = MonitorApplication::sole();
        $this->assertSame($joao->id, $application->user_id);
        $this->assertSame($this->t01->id, $application->class_group_id);
        $this->assertSame('Tirei 10 em LP1.', $application->message);
        $this->assertSame(MonitorApplicationStatus::Pending, $application->status);

        $this->actingAs($joao)
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('classGroups.0.application', ['status' => 'pending', 'rejection_reason' => null])
                ->where('classGroups.0.is_monitor', false)
                ->where('classGroups.0.can_apply', false));

        $this->actingAs($this->ana)
            ->get(route('professor.class-groups.show', $this->t01))
            ->assertInertia(fn (Assert $page) => $page
                ->has('applications', 1)
                ->where('applications.0.student.name', 'João Silva')
                ->where('applications.0.message', 'Tirei 10 em LP1.'));
    }

    public function test_the_message_is_optional_and_up_to_500_characters(): void
    {
        $joao = User::factory()->create();

        $this->actingAs($joao)
            ->post(route('class-groups.applications.store', $this->t01), ['message' => str_repeat('a', 501)])
            ->assertSessionHasErrors(['message' => 'A mensagem deve ter no máximo 500 caracteres.']);

        $this->post(route('class-groups.applications.store', $this->t01), ['message' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull(MonitorApplication::sole()->message);
    }

    #[TestDox('Cenário: Solicitação repetida')]
    public function test_only_one_pending_application_per_class_group(): void
    {
        $joao = User::factory()->create();
        MonitorApplication::factory()->for($this->t01)->for($joao, 'student')->create();

        $this->actingAs($joao)
            ->post(route('class-groups.applications.store', $this->t01))
            ->assertSessionHasErrors(['application' => 'Você já tem uma solicitação pendente para esta turma']);

        $this->assertSame(1, MonitorApplication::count());
    }

    public function test_students_apply_again_after_a_rejection(): void
    {
        $joao = User::factory()->create();
        MonitorApplication::factory()->rejected()->for($this->t01)->for($joao, 'student')->create();

        $this->actingAs($joao)
            ->post(route('class-groups.applications.store', $this->t01))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, MonitorApplication::pending()->count());
    }

    #[TestDox('Cenário: Monitor não solicita')]
    public function test_monitors_cannot_apply(): void
    {
        $joao = User::factory()->create();
        $this->t01->monitors()->attach($joao, ['appointed_by' => $this->ana->id, 'appointed_at' => now()]);

        $this->actingAs($joao)
            ->post(route('class-groups.applications.store', $this->t01))
            ->assertSessionHasErrors(['application' => 'Você já é monitor desta turma.']);

        $this->assertSame(0, MonitorApplication::count());
    }

    public function test_the_course_page_shows_who_can_apply(): void
    {
        $student = User::factory()->create();
        $monitor = User::factory()->create();
        $this->t01->monitors()->attach($monitor, ['appointed_by' => $this->ana->id, 'appointed_at' => now()]);
        MonitorApplication::factory()->rejected()->for($this->t01)->for($student, 'student')
            ->create(['rejection_reason' => 'Antigo', 'created_at' => now()->subWeek()]);
        MonitorApplication::factory()->rejected()->for($this->t01)->for($student, 'student')
            ->create(['rejection_reason' => 'Vagas preenchidas.']);
        MonitorApplication::factory()->for($this->t01)->create();

        $this->actingAs($student)
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('classGroups.0.application', ['status' => 'rejected', 'rejection_reason' => 'Vagas preenchidas.'])
                ->where('classGroups.0.can_apply', true));

        $this->actingAs($monitor)
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('classGroups.0.application', null)
                ->where('classGroups.0.is_monitor', true)
                ->where('classGroups.0.can_apply', false));

        $this->actingAs($this->ana)
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('classGroups.0.application', null)
                ->where('classGroups.0.can_apply', false));
    }

    public function test_only_students_apply_to_class_groups_of_the_current_semester_and_active_courses(): void
    {
        $this->post(route('class-groups.applications.store', $this->t01))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->professor()->create())
            ->post(route('class-groups.applications.store', $this->t01))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('class-groups.applications.store', $this->t01))
            ->assertForbidden();

        $student  = User::factory()->create();
        $previous = ClassGroup::factory()->create(['semester' => '2026.1']);
        $archived = ClassGroup::factory()->for(Course::factory()->archived())->create();

        $this->actingAs($student)
            ->post(route('class-groups.applications.store', $previous))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('class-groups.applications.store', $archived))
            ->assertForbidden();

        $this->assertSame(0, MonitorApplication::count());
    }
}
