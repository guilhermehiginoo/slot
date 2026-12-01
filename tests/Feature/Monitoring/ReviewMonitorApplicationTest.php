<?php

namespace Tests\Feature\Monitoring;

use App\Enums\MonitorApplicationStatus;
use App\Models\{ClassGroup, ClassMonitor, Course, MonitorApplication, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class ReviewMonitorApplicationTest extends TestCase
{
    use RefreshDatabase;

    private ClassGroup $t01;

    private User $ana;

    private User $joao;

    private MonitorApplication $application;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);

        $this->ana  = User::factory()->professor()->create();
        $this->joao = User::factory()->create(['name' => 'João Silva']);
        $this->t01  = ClassGroup::factory()
            ->for(Course::factory()->create(['code' => 'IMD0030']))
            ->create(['number' => 'T01']);
        $this->t01->professors()->attach($this->ana);
        $this->application = MonitorApplication::factory()->for($this->t01)->for($this->joao, 'student')->create();
    }

    #[TestDox('Cenário: O professor aprova')]
    public function test_approving_makes_the_student_a_monitor(): void
    {
        $this->travelTo('2026-12-01 12:00:00');

        $this->actingAs($this->ana)
            ->from(route('professor.class-groups.show', $this->t01))
            ->patch(route('professor.applications.update', $this->application), ['status' => 'approved'])
            ->assertRedirect(route('professor.class-groups.show', $this->t01))
            ->assertSessionHasNoErrors();

        $this->assertSame(MonitorApplicationStatus::Approved, $this->application->fresh()->status);

        $classMonitor = ClassMonitor::query()->where('class_group_id', $this->t01->id)->where('user_id', $this->joao->id)->sole();
        $this->assertSame($this->ana->id, $classMonitor->appointed_by);
        $this->assertSame('2026-12-01 12:00:00', $classMonitor->appointed_at->toDateTimeString());
        $this->assertTrue($this->t01->monitors()->whereKey($this->joao->id)->exists());

        $this->actingAs($this->joao)
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('classGroups.0.is_monitor', true)
                ->where('classGroups.0.application.status', 'approved'));
    }

    public function test_approving_brings_back_a_removed_monitor(): void
    {
        $carlos = User::factory()->professor()->create();
        $this->t01->monitors()->attach($this->joao, ['appointed_by' => $carlos->id, 'appointed_at' => now()->subMonth()]);
        ClassMonitor::query()->where('user_id', $this->joao->id)->update(['removed_at' => now()->subWeek()]);

        $this->actingAs($this->ana)
            ->patch(route('professor.applications.update', $this->application), ['status' => 'approved'])
            ->assertSessionHasNoErrors();

        $classMonitor = ClassMonitor::query()->where('user_id', $this->joao->id)->sole();
        $this->assertNull($classMonitor->getAttribute('removed_at'));
        $this->assertSame($this->ana->id, $classMonitor->appointed_by);
    }

    #[TestDox('Cenário: O professor recusa')]
    public function test_rejecting_requires_and_shows_the_reason(): void
    {
        $this->actingAs($this->ana)
            ->patch(route('professor.applications.update', $this->application), ['status' => 'rejected'])
            ->assertSessionHasErrors(['rejection_reason' => 'Informe o motivo da recusa.']);

        $this->patch(route('professor.applications.update', $this->application), [
            'status'           => 'rejected',
            'rejection_reason' => str_repeat('a', 501),
        ])->assertSessionHasErrors(['rejection_reason' => 'O motivo deve ter no máximo 500 caracteres.']);

        $this->assertSame(MonitorApplicationStatus::Pending, $this->application->fresh()->status);

        $this->patch(route('professor.applications.update', $this->application), [
            'status'           => 'rejected',
            'rejection_reason' => 'As vagas de monitoria desta turma já foram preenchidas.',
        ])->assertSessionHasNoErrors();

        $application = $this->application->fresh();
        $this->assertSame(MonitorApplicationStatus::Rejected, $application->status);
        $this->assertSame('As vagas de monitoria desta turma já foram preenchidas.', $application->rejection_reason);
        $this->assertFalse($this->t01->monitors()->whereKey($this->joao->id)->exists());

        $this->actingAs($this->joao)
            ->get(route('courses.show', 'IMD0030'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('classGroups.0.application', [
                    'status'           => 'rejected',
                    'rejection_reason' => 'As vagas de monitoria desta turma já foram preenchidas.',
                ]));
    }

    public function test_only_pending_applications_are_reviewed(): void
    {
        $this->application->update(['status' => MonitorApplicationStatus::Rejected]);

        $this->actingAs($this->ana)
            ->patch(route('professor.applications.update', $this->application), ['status' => 'approved'])
            ->assertSessionHasErrors(['application' => 'Esta solicitação não está mais pendente.']);

        $this->patch(route('professor.applications.update', $this->application), ['status' => 'pending'])
            ->assertSessionHasErrors('status');

        $this->assertFalse($this->t01->monitors()->exists());
    }

    public function test_only_professors_of_the_class_group_review_its_applications(): void
    {
        $this->patch(route('professor.applications.update', $this->application), ['status' => 'approved'])
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->professor()->create())
            ->patch(route('professor.applications.update', $this->application), ['status' => 'approved'])
            ->assertForbidden();

        $this->actingAs($this->joao)
            ->patch(route('professor.applications.update', $this->application), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame(MonitorApplicationStatus::Pending, $this->application->fresh()->status);
    }
}
