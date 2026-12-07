<?php

namespace Tests\Feature\Conversations;

use App\Models\{Conversation, Message, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Receber uma mensagem')]
    public function test_inbox_lists_only_own_conversations_and_counts_received_messages(): void
    {
        $viewer = User::factory()->create();
        $joao   = User::factory()->create(['name' => 'João']);
        $other  = User::factory()->create();
        $first  = Conversation::factory()->between($viewer, $joao)->create();
        $recent = Conversation::factory()->between($viewer, $other)->create();

        Message::factory()->for($first)->for($joao, 'sender')->create();
        Message::factory()->for($first)->for($viewer, 'sender')->create(['body' => 'Minha resposta']);
        Message::factory()->for($recent)->for($other, 'sender')->create(['body' => 'Chegou agora']);
        Message::factory()->create();

        $this->actingAs($viewer)->get('/mensagens')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('conversations/index')
            ->where('unreadMessages', 2)
            ->has('conversations.data', 2)
            ->where('conversations.data.0.id', $recent->id)
            ->where('conversations.data.0.preview', 'Chegou agora')
            ->where('conversations.data.1.participant', 'João')
            ->where('conversations.data.1.preview', 'Minha resposta')
            ->where('conversations.data.1.unread', 1));
    }

    #[TestDox('Cenário: Lista mostra quem mandou a última mensagem e quando')]
    public function test_inbox_shows_who_sent_the_last_message_and_when(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(19, 8));
        $viewer = User::factory()->create();
        $mine   = Conversation::factory()->between($viewer, User::factory()->create())->create();
        $theirs = Conversation::factory()->between($viewer, $other = User::factory()->create())->create();
        $empty  = Conversation::factory()->between($viewer, User::factory()->create())->create();

        Message::factory()->for($mine)->for($viewer, 'sender')->create();
        Message::factory()->for($theirs)->for($other, 'sender')->create();

        $this->actingAs($viewer)->get(route('conversations.index'))->assertInertia(fn (Assert $page) => $page
            ->where('conversations.data.0.id', $theirs->id)
            ->where('conversations.data.0.last_message_mine', false)
            ->where('conversations.data.0.last_message_at', '2026-12-07T16:08:00-03:00')
            ->where('conversations.data.1.id', $mine->id)
            ->where('conversations.data.1.last_message_mine', true)
            ->where('conversations.data.2.id', $empty->id)
            ->where('conversations.data.2.last_message_mine', false)
            ->where('conversations.data.2.last_message_at', null));
    }

    public function test_conversation_without_messages_is_listed_last(): void
    {
        $viewer  = User::factory()->create();
        $empty   = Conversation::factory()->between($viewer, User::factory()->create())->create();
        $withOne = Conversation::factory()->between($viewer, User::factory()->create())->create();
        Message::factory()->for($withOne)->create();

        $this->actingAs($viewer)->get(route('conversations.index'))->assertInertia(fn (Assert $page) => $page
            ->where('conversations.data.0.id', $withOne->id)
            ->where('conversations.data.1.id', $empty->id)
            ->where('conversations.data.1.preview', null));
    }

    #[TestDox('Cenário: Ler zera o indicador')]
    public function test_opening_marks_only_received_messages_in_that_conversation(): void
    {
        $viewer       = User::factory()->create();
        $sender       = User::factory()->create();
        $conversation = Conversation::factory()->between($viewer, $sender)->create();
        $received     = Message::factory()->count(2)->for($conversation)->for($sender, 'sender')->create();
        $sent         = Message::factory()->for($conversation)->for($viewer, 'sender')->create();

        $this->actingAs(User::factory()->create())->get(route('conversations.show', $conversation))->assertForbidden();
        $this->assertNull($received->firstOrFail()->refresh()->read_at);

        $this->actingAs($viewer)
            ->withHeader('Purpose', 'prefetch')
            ->get(route('conversations.show', $conversation))
            ->assertOk();
        $this->assertNull($received->firstOrFail()->refresh()->read_at);

        $this->withHeader('Purpose', '')->get(route('conversations.show', $conversation))
            ->assertInertia(fn (Assert $page) => $page->where('unreadMessages', 0));

        $this->assertCount(2, $conversation->messages()->whereNotNull('read_at')->get());
        $this->assertNull($sent->refresh()->read_at);
    }

    #[TestDox('Cenário: Mensagem nova com a conversa aberta')]
    public function test_partial_refresh_returns_and_marks_a_new_received_message(): void
    {
        $viewer       = User::factory()->create();
        $sender       = User::factory()->create();
        $conversation = Conversation::factory()->between($viewer, $sender)->create();
        $url          = route('conversations.show', $conversation);

        $initial = $this->actingAs($viewer)->get($url)->assertOk();
        $message = Message::factory()->for($conversation)->for($sender, 'sender')->create();

        $this->get($url, [
            'X-Inertia'                   => 'true',
            'X-Inertia-Version'           => $initial->viewData('page')['version'],
            'X-Inertia-Partial-Component' => 'conversations/show',
            'X-Inertia-Partial-Data'      => 'messages,unreadMessages',
        ])->assertOk()
            ->assertJsonPath('props.messages.data.0.id', $message->id)
            ->assertJsonPath('props.unreadMessages', 0);

        $this->assertNotNull($message->refresh()->read_at);
    }
}
