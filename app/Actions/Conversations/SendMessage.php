<?php

namespace App\Actions\Conversations;

use App\Models\{Conversation, Message, User};
use Illuminate\Support\Facades\DB;

class SendMessage
{
    public function handle(User $sender, Conversation $conversation, string $body): Message
    {
        return DB::transaction(function () use ($sender, $conversation, $body): Message {
            $message = $conversation->messages()->create(['user_id' => $sender->id, 'body' => $body]);
            $conversation->touch();

            return $message;
        });
    }
}
