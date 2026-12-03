<?php

namespace Tests\Feature\Conversations;

use App\Events\MessageSent;
use App\Models\{Conversation, User};
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RealtimeConversationTest extends TestCase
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
        $this->conversation = Conversation::factory()->between($this->maria, $this->joao)->create();
    }

    #[TestDox('Cenário: Mensagem chega em tempo real')]
    public function test_sending_broadcasts_on_the_private_channel(): void
    {
        Event::fake([MessageSent::class]);

        $this->actingAs($this->joao)
            ->post(route('conversations.messages.store', $this->conversation), ['body' => 'Pode vir amanhã às 14h.']);

        $message = $this->conversation->messages()->sole();

        Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($message): bool {
            return $event->broadcastOn() == [new PrivateChannel("conversations.{$this->conversation->id}")]
                && $event->broadcastAs() === 'message.sent'
                && $event->broadcastWith() === ['id' => $message->id, 'sender_id' => $this->joao->id];
        });
    }

    #[TestDox('Cenário: Canal privado')]
    public function test_only_participants_can_listen_to_the_channel(): void
    {
        $this->useReverbBroadcaster();
        $pedro   = User::factory()->create(['name' => 'Pedro Lima']);
        $channel = ['socket_id' => '1234.5678', 'channel_name' => "private-conversations.{$this->conversation->id}"];

        $this->actingAs($this->maria)->post('/broadcasting/auth', $channel)->assertOk()->assertJsonStructure(['auth']);
        $this->actingAs($this->joao)->post('/broadcasting/auth', $channel)->assertOk();
        $this->actingAs($pedro)->post('/broadcasting/auth', $channel)->assertForbidden();
    }

    public function test_message_is_saved_even_when_the_websocket_server_is_down(): void
    {
        $this->useReverbBroadcaster(port: 1);

        $this->actingAs($this->joao)
            ->from(route('conversations.show', $this->conversation))
            ->post(route('conversations.messages.store', $this->conversation), ['body' => 'Chegou?'])
            ->assertRedirect(route('conversations.show', $this->conversation));

        $this->assertDatabaseHas('messages', ['conversation_id' => $this->conversation->id, 'body' => 'Chegou?']);
    }

    private function useReverbBroadcaster(int $port = 8080): void
    {
        config([
            'broadcasting.default'                    => 'reverb',
            'broadcasting.connections.reverb.key'     => 'test-key',
            'broadcasting.connections.reverb.secret'  => 'test-secret',
            'broadcasting.connections.reverb.app_id'  => 'test-app',
            'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => $port, 'scheme' => 'http', 'useTLS' => false],
        ]);

        require base_path('routes/channels.php');
    }
}
