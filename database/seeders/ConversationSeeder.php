<?php

namespace Database\Seeders;

use App\Models\{Conversation, User};
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $student = User::query()->where('email', 'student@slot.test')->firstOrFail();

        $this->conversation($student, 'monitor@slot.test', [
            [$student, 'Oi! Vou no atendimento de terça, posso levar a lista 4 de ponteiros?'],
            [null, 'Pode sim. Tenta fazer as duas primeiras antes, que a gente foca nas outras.'],
            [$student, 'Beleza, obrigado!'],
        ]);

        $this->conversation($student, 'ana.costa@slot.test', [
            [$student, 'Professora, a segunda unidade cobre herança múltipla?'],
            [null, 'Não, só herança simples e polimorfismo. Herança múltipla fica para a terceira unidade.'],
        ]);

        $lucas = User::query()->where('email', 'lucas.almeida@slot.test')->firstOrFail();

        $this->conversation($lucas, 'joao.silva@slot.test', [
            [$lucas, 'João, não entendi por que meu ponteiro perde o valor depois que a função retorna.'],
            [null, 'Você está devolvendo o endereço de uma variável local. Aloca com new ou devolve por valor.'],
            [$lucas, 'Funcionou! Valeu demais.'],
        ]);
    }

    /**
     * @param  list<array{0: User|null, 1: string}>  $messages
     */
    private function conversation(User $student, string $email, array $messages): void
    {
        $other        = User::query()->where('email', $email)->firstOrFail();
        $conversation = Conversation::query()->firstOrCreate(Conversation::pairOf($student, $other));

        if ($conversation->messages()->exists()) {
            return;
        }

        foreach ($messages as [$sender, $body]) {
            $conversation->messages()->create(['user_id' => ($sender ?? $other)->id, 'body' => $body]);
        }
    }
}
