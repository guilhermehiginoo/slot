<?php

namespace Tests\Feature\Conversations;

use App\Models\{Conversation, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class SendMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $joao;

    private User $maria;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->joao         = User::factory()->create(['name' => 'João Silva']);
        $this->maria        = User::factory()->create(['name' => 'Maria Souza']);
        $this->conversation = Conversation::factory()->between($this->maria, $this->joao)->create(['updated_at' => now()->subDay()]);
    }

    #[TestDox('Cenário: Responder em conversa existente')]
    public function test_replies_even_when_the_other_person_is_no_longer_public(): void
    {
        $this->actingAs($this->maria)
            ->from(route('conversations.show', $this->conversation))
            ->post(route('conversations.messages.store', $this->conversation), ['body' => '  Ainda dá para tirar uma dúvida?  '])
            ->assertRedirect(route('conversations.show', $this->conversation));

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $this->conversation->id,
            'user_id'         => $this->maria->id,
            'body'            => 'Ainda dá para tirar uma dúvida?',
        ]);
        $this->assertTrue($this->conversation->fresh()->updated_at->isToday());
    }

    #[TestDox('Cenário: Mensagem inválida')]
    public function test_rejects_empty_or_too_long_messages(): void
    {
        $this->actingAs($this->joao);

        $this->post(route('conversations.messages.store', $this->conversation), ['body' => '   '])
            ->assertSessionHasErrors(['body' => 'Escreva uma mensagem.']);

        $this->post(route('conversations.messages.store', $this->conversation), ['body' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['body' => 'A mensagem pode ter no máximo 2000 caracteres.']);

        $this->post(route('conversations.messages.store', $this->conversation), ['body' => str_repeat('a', 2000)])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->conversation->messages()->count());
    }
}
