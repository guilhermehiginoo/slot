<?php

namespace Tests\Feature\Monitoring;

use App\Models\{ClassGroup, MonitorInvitation, MonitorReview, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Schema};
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class MonitorReviewsTest extends TestCase
{
    use RefreshDatabase;

    private User $monitor;

    private User $professor;

    private ClassGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 11, 29));
        $this->monitor   = User::factory()->create();
        $this->professor = User::factory()->professor()->create();
        $this->group     = ClassGroup::factory()->create();
        $this->group->professors()->attach($this->professor);
        $this->group->monitors()->attach($this->monitor, ['appointed_by' => $this->professor->id, 'appointed_at' => now()]);
    }

    #[TestDox('Cenário: Monitor vê suas avaliações')]
    public function test_monitor_sees_anonymous_reviews_in_the_calendar_window(): void
    {
        $this->review('2026-09', 4, 'Explicação clara');
        $this->review('2026-10', 5);
        $this->review('2026-11', 5);
        $this->review('2026-08', 1, 'Fora da janela');
        $this->review('2026-12', 1, 'Mês futuro');

        $this->actingAs($this->monitor)->get(route('monitor.reviews.index'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('monitoring/reviews/index')
                ->has('summaries', 1)
                ->where('summaries.0.average', 4.7)
                ->where('summaries.0.comments', ['Explicação clara'])
                ->missing('summaries.0.count'));
    }

    #[TestDox('Cenário: Poucas avaliações')]
    public function test_two_reviews_expose_no_average_or_comments(): void
    {
        $this->review('2026-11', 5, 'Comentário privado');
        $this->review('2026-11', 4);

        $this->actingAs($this->monitor)->get(route('monitor.reviews.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('summaries.0.average', null)
                ->where('summaries.0.comments', []));

        $this->actingAs($this->professor)->get(route('professor.class-groups.show', $this->group))
            ->assertInertia(fn (Assert $page) => $page->where('monitors.0.reviews', null));
    }

    #[TestDox('Cenário: Professor vê a média dos monitores')]
    public function test_professor_sees_only_the_aggregate(): void
    {
        $this->review('2026-11', 5, 'Somente para o monitor');
        $this->review('2026-10', 5);
        $this->review('2026-09', 4);

        $this->actingAs($this->professor)->get(route('professor.class-groups.show', $this->group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('monitors.0.reviews', ['average' => 4.7, 'count' => 3]));
    }

    #[TestDox('Cenário: Professor de outra turma')]
    public function test_other_professors_cannot_see_the_reviews(): void
    {
        $this->actingAs(User::factory()->professor()->create())
            ->get(route('professor.class-groups.show', $this->group))->assertForbidden();
    }

    public function test_review_table_does_not_store_identity_or_timestamps(): void
    {
        $this->assertSame(
            ['id', 'class_monitor_id', 'month', 'rating', 'comment'],
            Schema::getColumnListing('monitor_reviews'),
        );
    }

    public function test_monitor_sees_only_their_own_class_memberships(): void
    {
        $other = MonitorReview::factory()->create(['comment' => 'Comentário de outra monitoria']);
        MonitorReview::factory()->count(2)->create(['class_monitor_id' => $other->class_monitor_id]);

        $this->actingAs($this->monitor)->get(route('monitor.reviews.index'))
            ->assertInertia(fn (Assert $page) => $page->has('summaries', 1)
                ->where('summaries.0.id', $this->group->id)
                ->where('summaries.0.comments', []));
    }

    public function test_removal_and_reappointment_preserve_the_same_membership(): void
    {
        $this->review('2026-11', 5, 'Comentário preservado');
        $this->review('2026-11', 5);
        $this->review('2026-11', 5);
        $membership = MonitorReview::query()->firstOrFail()->class_monitor_id;

        $this->actingAs($this->professor)
            ->delete(route('professor.class-groups.monitors.destroy', [$this->group, $this->monitor]))
            ->assertRedirect();
        $this->assertNotNull(DB::table('class_monitor')->where('id', $membership)->value('removed_at'));
        $this->assertDatabaseCount('monitor_reviews', 3);
        $this->actingAs($this->monitor)->get(route('monitor.reviews.index'))->assertForbidden();

        $invitation = MonitorInvitation::factory()->create([
            'class_group_id' => $this->group->id,
            'user_id'        => $this->monitor->id,
            'invited_by'     => $this->professor->id,
        ]);
        $this->patch(route('invitations.update', $invitation), ['status' => 'accepted'])->assertRedirect();

        $this->assertDatabaseHas('class_monitor', ['id' => $membership, 'removed_at' => null]);
        $this->get(route('monitor.reviews.index'))->assertInertia(fn (Assert $page) => $page
            ->where('summaries.0.average', 5)
            ->where('summaries.0.comments', ['Comentário preservado']));
    }

    public function test_migration_assigns_an_id_without_losing_an_existing_membership(): void
    {
        $reviews            = require database_path('migrations/2026_11_29_000001_create_monitor_reviews_table.php');
        $membershipIdentity = require database_path('migrations/2026_11_29_000000_add_identity_to_class_monitor_table.php');
        $reviews->down();
        $membershipIdentity->down();

        $membershipIdentity->up();
        $reviews->up();

        $this->assertDatabaseHas('class_monitor', [
            'class_group_id' => $this->group->id,
            'user_id'        => $this->monitor->id,
            'appointed_by'   => $this->professor->id,
            'appointed_at'   => now(),
            'removed_at'     => null,
        ]);
        $this->assertGreaterThan(0, $this->group->monitors()->firstOrFail()->pivot->id);
    }

    private function review(string $month, int $rating, ?string $comment = null): void
    {
        MonitorReview::factory()->create([
            'class_monitor_id' => $this->group->monitors()->firstOrFail()->pivot->id,
            'month'            => $month,
            'rating'           => $rating,
            'comment'          => $comment,
        ]);
    }
}
