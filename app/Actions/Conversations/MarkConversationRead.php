<?php

namespace App\Actions\Conversations;

use App\Models\{Conversation, User};

class MarkConversationRead
{
    public function handle(Conversation $conversation, User $viewer): void
    {
        $conversation->messages()->unreadFor($viewer)->update(['read_at' => now()]);
    }
}
