<?php

namespace Tests\Feature\Conversations;

use App\Models\{ClassGroup, Conversation, Message, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class ShowConversationTest extends TestCase
{
    use RefreshDatabase;

    private User $joao;

    private User $maria;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);
        $this->travelTo('2026-12-03 12:00:00');

        $classGroup = ClassGroup::factory()->create();
        $ana        = User::factory()->professor()->create();
        $classGroup->professors()->attach($ana);

        $this->joao = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@slot.test']);
        $classGroup->monitors()->attach($this->joao, ['appointed_by' => $ana->id, 'appointed_at' => now()]);

        $this->maria        = User::factory()->create(['name' => 'Maria Souza']);
        $this->conversation = Conversation::factory()->between($this->maria, $this->joao)->create();
    }

    public function test_shows_the_messages_in_order(): void
    {
        $first  = $this->message($this->maria, 'Oi, <b>João</b>!');
        $second = $this->message($this->joao, "Oi!\nTudo bem?");

        $this->actingAs($this->maria)
            ->get(route('conversations.show', $this->conversation))
            ->assertOk()
            ->assertDontSee('joao@slot.test')
            ->assertInertia(fn (Assert $page) => $page
                ->component('conversations/show')
                ->where('conversation.id', $this->conversation->id)
                ->where('participant', ['id' => $this->joao->id, 'name' => 'João Silva', 'profile_visible' => true])
                ->where('messages.data', [
                    ['id' => $first->id, 'body' => 'Oi, <b>João</b>!', 'mine' => true, 'sent_at' => '2026-12-03T09:00:00-03:00'],
                    ['id' => $second->id, 'body' => "Oi!\nTudo bem?", 'mine' => false, 'sent_at' => '2026-12-03T09:00:00-03:00'],
                ]));
    }

    public function test_shows_the_latest_fifty_messages_first(): void
    {
        foreach (range(1, 55) as $number) {
            $this->message($number % 2 ? $this->maria : $this->joao, "Mensagem {$number}");
        }

        $this->actingAs($this->joao)
            ->get(route('conversations.show', $this->conversation))
            ->assertInertia(fn (Assert $page) => $page
                ->has('messages.data', 50)
                ->where('messages.data.0.body', 'Mensagem 6')
                ->where('messages.data.49.body', 'Mensagem 55')
                ->whereNot('messages.next_page_url', null)
                ->where('participant.profile_visible', false));

        $this->get(route('conversations.show', [$this->conversation, 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('messages.data', 5)
                ->where('messages.data.0.body', 'Mensagem 1'));
    }

    #[TestDox('Cenário: Privacidade')]
    public function test_only_participants_can_open_or_write(): void
    {
        $pedro = User::factory()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$pedro, $admin] as $outsider) {
            $this->actingAs($outsider)->get(route('conversations.show', $this->conversation))->assertForbidden();
            $this->post(route('conversations.messages.store', $this->conversation), ['body' => 'Oi'])->assertForbidden();
        }

        $this->assertSame(0, Message::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('conversations.show', $this->conversation))->assertRedirect(route('login'));
    }

    private function message(User $sender, string $body): Message
    {
        return Message::factory()->for($this->conversation)->create(['user_id' => $sender->id, 'body' => $body]);
    }
}
