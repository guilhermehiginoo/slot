<?php

namespace Tests\Feature\Conversations;

use App\Events\MessageUpdated;
use App\Models\{Conversation, Message, User};
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class EditDeleteMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $joao;

    private User $maria;

    private Conversation $conversation;

    private Message $message;

    protected function setUp(): void
    {
        parent::setUp();

        $this->joao         = User::factory()->create(['name' => 'João Silva']);
        $this->maria        = User::factory()->create(['name' => 'Maria Souza']);
        $this->conversation = Conversation::factory()->between($this->maria, $this->joao)->create();
        $this->message      = Message::factory()->for($this->conversation)->create(['user_id' => $this->maria->id, 'body' => 'Amanha as 14h']);
    }

    #[TestDox('Cenário: Editar a própria mensagem')]
    public function test_author_edits_the_message_and_sees_when_it_was_edited(): void
    {
        Event::fake([MessageUpdated::class]);
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(13, 30));

        $this->actingAs($this->maria)
            ->from(route('conversations.show', $this->conversation))
            ->patch($this->messageRoute('update'), ['body' => '  Amanhã às 14h  '])
            ->assertRedirect(route('conversations.show', $this->conversation));

        $this->assertSame('Amanhã às 14h', $this->message->fresh()->body);

        $this->actingAs($this->joao)
            ->get(route('conversations.show', $this->conversation))
            ->assertInertia(fn (Assert $page) => $page
                ->where('messages.data.0.body', 'Amanhã às 14h')
                ->where('messages.data.0.edited_at', '2026-12-08T10:30:00-03:00')
                ->where('messages.data.0.deleted', false));

        Event::assertDispatched(MessageUpdated::class, fn (MessageUpdated $event): bool => $event->broadcastOn() == [new PrivateChannel("conversations.{$this->conversation->id}")]
            && $event->broadcastAs() === 'message.updated'
            && $event->broadcastWith() === ['id' => $this->message->id, 'sender_id' => $this->maria->id]);
    }

    #[TestDox('Cenário: Apagar a própria mensagem')]
    public function test_author_deletes_the_message_and_both_sides_see_it_was_deleted(): void
    {
        Event::fake([MessageUpdated::class]);

        $this->actingAs($this->maria)
            ->delete($this->messageRoute('destroy'))
            ->assertRedirect();

        $this->assertNotNull($this->message->fresh()->deleted_at);
        $this->assertSame('', $this->message->fresh()->body);
        Event::assertDispatched(MessageUpdated::class);

        foreach ([$this->maria, $this->joao] as $user) {
            $this->actingAs($user)
                ->get(route('conversations.show', $this->conversation))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('messages.data.0.body', null)
                    ->where('messages.data.0.deleted', true)
                    ->where('conversations.data.0.preview', 'Mensagem apagada'));
        }
    }

    #[TestDox('Cenário: Não mexer na mensagem de outra pessoa')]
    public function test_only_the_author_can_edit_or_delete(): void
    {
        $pedro = User::factory()->create();

        foreach ([$this->joao, $pedro] as $user) {
            $this->actingAs($user)->patch($this->messageRoute('update'), ['body' => 'Mudei'])->assertForbidden();
            $this->actingAs($user)->delete($this->messageRoute('destroy'))->assertForbidden();
        }

        $this->assertSame('Amanha as 14h', $this->message->fresh()->body);
        $this->assertNull($this->message->fresh()->deleted_at);
    }

    public function test_a_deleted_message_cannot_be_edited_or_deleted_again(): void
    {
        $this->message->update(['body' => '', 'deleted_at' => now()]);

        $this->actingAs($this->maria)->patch($this->messageRoute('update'), ['body' => 'Voltei'])->assertForbidden();
        $this->actingAs($this->maria)->delete($this->messageRoute('destroy'))->assertForbidden();
    }

    public function test_edited_text_follows_the_send_rules(): void
    {
        $this->actingAs($this->maria);

        $this->patch($this->messageRoute('update'), ['body' => '   '])
            ->assertSessionHasErrors(['body' => 'Escreva uma mensagem.']);
        $this->patch($this->messageRoute('update'), ['body' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['body' => 'A mensagem pode ter no máximo 2000 caracteres.']);

        $this->assertNull($this->message->fresh()->edited_at);
    }

    public function test_the_message_must_belong_to_the_conversation(): void
    {
        $other = Conversation::factory()->between($this->maria, User::factory()->create())->create();

        $this->actingAs($this->maria)
            ->patch(route('conversations.messages.update', [$other, $this->message]), ['body' => 'Oi'])
            ->assertNotFound();
    }

    private function messageRoute(string $action): string
    {
        return route("conversations.messages.{$action}", [$this->conversation, $this->message]);
    }
}
