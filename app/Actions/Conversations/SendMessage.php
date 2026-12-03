<?php

namespace App\Actions\Conversations;

use App\Events\MessageSent;
use App\Models\{Conversation, Message, User};
use Illuminate\Support\Facades\DB;

class SendMessage
{
    public function handle(User $sender, Conversation $conversation, string $body): Message
    {
        $message = DB::transaction(function () use ($sender, $conversation, $body): Message {
            $message = $conversation->messages()->create(['user_id' => $sender->id, 'body' => $body]);
            $conversation->touch();

            return $message;
        });

        rescue(fn () => MessageSent::dispatch($message));

        return $message;
    }
}
