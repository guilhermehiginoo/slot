<?php

namespace App\Actions\Conversations;

use App\Models\{Conversation, User};
use Illuminate\Database\UniqueConstraintViolationException;

class StartConversation
{
    public function handle(User $sender, User $recipient): Conversation
    {
        $pair = Conversation::pairOf($sender, $recipient);

        try {
            return Conversation::query()->firstOrCreate($pair);
        } catch (UniqueConstraintViolationException) {
            return Conversation::query()->where($pair)->firstOrFail();
        }
    }
}
