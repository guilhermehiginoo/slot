<?php

namespace App\Policies;

use App\Models\{Conversation, User};

class ConversationPolicy
{
    public function create(User $user, User $recipient): bool
    {
        return $user->id !== $recipient->id
            && User::query()->whereKey($recipient->id)->listedInDirectory()->exists();
    }

    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }

    public function reply(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user);
    }
}
