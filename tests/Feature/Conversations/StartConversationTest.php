<?php

namespace Tests\Feature\Conversations;

use App\Models\{ClassGroup, Conversation, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class StartConversationTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $joao;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();

        config(['slot.current_semester' => '2026.2']);

        $classGroup = ClassGroup::factory()->create();
        $this->ana  = User::factory()->professor()->create(['name' => 'Ana Costa']);
        $classGroup->professors()->attach($this->ana);

        $this->joao = User::factory()->create(['name' => 'João Silva']);
        $classGroup->monitors()->attach($this->joao, ['appointed_by' => $this->ana->id, 'appointed_at' => now()]);

        $this->maria = User::factory()->create(['name' => 'Maria Souza']);
    }

    #[TestDox('Cenário: Começar uma conversa pelo perfil')]
    public function test_starts_a_conversation_from_the_profile(): void
    {
        $this->actingAs($this->maria)
            ->get(route('people.show', $this->joao))
            ->assertInertia(fn (Assert $page) => $page->where('canMessage', true));

        $response = $this->post(route('people.conversations.store', $this->joao));

        $conversation = Conversation::query()->sole();
        $response->assertRedirect(route('conversations.show', $conversation));
        $this->assertSame([$this->joao->id, $this->maria->id], [$conversation->user_one_id, $conversation->user_two_id]);

        $this->post(route('conversations.messages.store', $conversation), ['body' => 'Oi, João!'])->assertRedirect();
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'user_id' => $this->maria->id, 'body' => 'Oi, João!']);
    }

    #[TestDox('Cenário: Reabrir a conversa existente')]
    public function test_reopens_the_existing_conversation_from_either_side(): void
    {
        $this->actingAs($this->joao)->post(route('people.conversations.store', $this->ana));
        $conversation = Conversation::query()->sole();

        $this->post(route('people.conversations.store', $this->ana))
            ->assertRedirect(route('conversations.show', $conversation));

        $this->actingAs($this->ana)
            ->post(route('people.conversations.store', $this->joao))
            ->assertRedirect(route('conversations.show', $conversation));

        $this->assertSame(1, Conversation::count());
    }

    #[TestDox('Cenário: Aluno não puxa conversa com aluno')]
    public function test_cannot_start_a_conversation_with_a_private_person(): void
    {
        $pedro = User::factory()->create(['name' => 'Pedro Henrique']);

        $this->actingAs($this->maria)->post(route('people.conversations.store', $pedro))->assertForbidden();
        $this->actingAs($this->ana)->post(route('people.conversations.store', $pedro))->assertForbidden();
        $this->actingAs($this->joao)->post(route('people.conversations.store', $this->joao))->assertForbidden();

        $this->get(route('people.show', $this->joao))
            ->assertInertia(fn (Assert $page) => $page->where('canMessage', false));

        $this->assertSame(0, Conversation::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->post(route('people.conversations.store', $this->joao))->assertRedirect(route('login'));
    }
}
