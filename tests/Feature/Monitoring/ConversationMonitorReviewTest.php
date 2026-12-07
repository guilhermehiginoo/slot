<?php

namespace Tests\Feature\Monitoring;

use App\Models\{ClassGroup, ClassMonitor, Conversation, Course, MonitorReview, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class ConversationMonitorReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $joao;

    private User $ana;

    private ClassGroup $t01;

    private ClassGroup $t02;

    private ClassGroup $previousT01;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);
        $this->travelTo('2026-12-10 12:00:00');

        $this->joao = User::factory()->create(['name' => 'João Silva']);
        $this->ana  = User::factory()->create(['name' => 'Ana Lima']);
        $professor  = User::factory()->professor()->create();
        $lp1        = Course::factory()->create(['code' => 'IMD0030', 'name' => 'Linguagem de Programação I']);

        $this->t01         = ClassGroup::factory()->for($lp1)->create(['number' => 'T01']);
        $this->t02         = ClassGroup::factory()->for($lp1)->create(['number' => 'T02']);
        $this->previousT01 = ClassGroup::factory()->for($lp1)->create(['semester' => '2026.1', 'number' => 'T01']);

        foreach ([$this->t01, $this->previousT01] as $classGroup) {
            $classGroup->monitors()->attach($this->ana, ['appointed_by' => $professor->id, 'appointed_at' => now()->subMonths(3)]);
        }

        $this->conversation = $this->conversationBetween($this->joao, $this->ana);
    }

    #[TestDox('Cenário: Avaliar depois de uma conversa')]
    public function test_student_reviews_a_monitor_who_replied_this_month(): void
    {
        $this->message($this->conversation, $this->joao, '2026-12-05 14:00:00');
        $this->message($this->conversation, $this->ana, '2026-12-05 15:00:00');

        $this->actingAs($this->joao)
            ->from(route('conversations.show', $this->conversation))
            ->post(route('conversations.reviews.store', $this->conversation), $this->review())
            ->assertRedirect(route('conversations.show', $this->conversation))
            ->assertSessionHasNoErrors();

        $classMonitor = $this->classMonitor($this->t01);
        $review       = MonitorReview::sole();
        $this->assertSame($classMonitor->id, $review->class_monitor_id);
        $this->assertSame('2026-12', $review->month);
        $this->assertSame(5, $review->rating);
        $this->assertSame('Explicou muito bem', $review->comment);
        $this->assertDatabaseHas('monitor_review_receipts', [
            'user_id'          => $this->joao->id,
            'class_monitor_id' => $classMonitor->id,
            'month'            => '2026-12',
        ]);
    }

    #[TestDox('Cenário: O monitor não respondeu')]
    public function test_cannot_review_a_monitor_who_did_not_reply_this_month(): void
    {
        $this->message($this->conversation, $this->ana, '2026-11-20 15:00:00');
        $this->message($this->conversation, $this->ana, '2026-12-01 02:00:00');
        $this->message($this->conversation, $this->joao, '2026-12-05 14:00:00');

        $this->actingAs($this->joao)
            ->post(route('conversations.reviews.store', $this->conversation), $this->review())
            ->assertForbidden();

        $this->message($this->conversation, $this->ana, '2026-12-01 03:00:00');

        $this->post(route('conversations.reviews.store', $this->conversation), $this->review())
            ->assertSessionHasNoErrors();

        $this->assertSame(1, MonitorReview::count());
    }

    #[TestDox('Cenário: Já avaliei pelo atendimento')]
    public function test_the_monthly_receipt_is_shared_with_bookings(): void
    {
        $this->message($this->conversation, $this->ana, '2026-12-05 15:00:00');
        DB::table('monitor_review_receipts')->insert([
            'user_id'          => $this->joao->id,
            'class_monitor_id' => $this->classMonitor($this->t01)->id,
            'month'            => '2026-12',
        ]);

        $this->actingAs($this->joao)
            ->post(route('conversations.reviews.store', $this->conversation), $this->review())
            ->assertSessionHasErrors(['rating' => 'Você já avaliou esta monitoria este mês']);

        $this->assertSame(0, MonitorReview::count());
    }

    #[TestDox('Cenário: Só as turmas da monitora')]
    public function test_only_class_groups_the_monitor_helps_with(): void
    {
        $this->message($this->conversation, $this->ana, '2026-12-05 15:00:00');
        $removed = ClassGroup::factory()->create();
        $removed->monitors()->attach($this->ana, ['appointed_by' => $this->joao->id, 'appointed_at' => now()->subMonth()]);
        ClassMonitor::query()->where('class_group_id', $removed->id)->update(['removed_at' => now()->subWeek()]);

        foreach ([$this->t02, $this->previousT01, $removed] as $classGroup) {
            $this->actingAs($this->joao)
                ->post(route('conversations.reviews.store', $this->conversation), $this->review(['class_group_id' => $classGroup->id]))
                ->assertSessionHasErrors(['class_group_id' => 'Selecione uma turma em que a pessoa é monitora.']);
        }

        $this->post(route('conversations.reviews.store', $this->conversation), $this->review(['class_group_id' => null]))
            ->assertSessionHasErrors(['class_group_id' => 'Selecione uma turma em que a pessoa é monitora.']);

        $this->assertSame(0, MonitorReview::count());
    }

    public function test_the_conversation_offers_the_review_only_when_allowed(): void
    {
        $this->message($this->conversation, $this->joao, '2026-12-05 14:00:00');

        $this->actingAs($this->joao)
            ->get(route('conversations.show', $this->conversation))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('reviewableClassGroups', null));

        $this->message($this->conversation, $this->ana, '2026-12-05 15:00:00');

        $this->get(route('conversations.show', $this->conversation))
            ->assertInertia(fn (Assert $page) => $page->where('reviewableClassGroups', [
                ['id' => $this->t01->id, 'code' => 'IMD0030', 'number' => 'T01', 'name' => 'Linguagem de Programação I'],
            ]));

        $this->actingAs($this->ana)
            ->get(route('conversations.show', $this->conversation))
            ->assertInertia(fn (Assert $page) => $page->where('reviewableClassGroups', null));
    }

    public function test_only_students_in_the_conversation_with_a_monitor_review(): void
    {
        $this->message($this->conversation, $this->ana, '2026-12-05 15:00:00');

        $this->actingAs(User::factory()->create())
            ->post(route('conversations.reviews.store', $this->conversation), $this->review())
            ->assertForbidden();

        $professor             = User::factory()->professor()->create();
        $professorConversation = $this->conversationBetween($professor, $this->ana);
        $this->message($professorConversation, $this->ana, '2026-12-05 15:00:00');

        $this->actingAs($professor)
            ->post(route('conversations.reviews.store', $professorConversation), $this->review())
            ->assertForbidden();

        $pedro               = User::factory()->create();
        $studentConversation = $this->conversationBetween($this->joao, $pedro);
        $this->message($studentConversation, $pedro, '2026-12-05 15:00:00');

        $this->actingAs($this->joao)
            ->post(route('conversations.reviews.store', $studentConversation), $this->review())
            ->assertForbidden();

        $this->assertSame(0, MonitorReview::count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function review(array $overrides = []): array
    {
        return [
            'class_group_id'    => $this->t01->id,
            'rating'            => 5,
            'comment'           => 'Explicou muito bem',
            'confirm_anonymity' => 'yes',
            ...$overrides,
        ];
    }

    private function conversationBetween(User $first, User $second): Conversation
    {
        return Conversation::query()->create(Conversation::pairOf($first, $second));
    }

    private function message(Conversation $conversation, User $sender, string $sentAt): void
    {
        $message = $conversation->messages()->create(['user_id' => $sender->id, 'body' => 'Oi']);
        $message->forceFill(['created_at' => $sentAt])->save();
    }

    private function classMonitor(ClassGroup $classGroup): ClassMonitor
    {
        return ClassMonitor::query()
            ->where('class_group_id', $classGroup->id)
            ->where('user_id', $this->ana->id)
            ->sole();
    }
}
