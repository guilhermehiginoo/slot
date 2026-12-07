<?php

namespace App\Policies;

use App\Models\{Conversation, User};

class ConversationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user, User $recipient): bool
    {
        return $user->id !== $recipient->id
            && $user->can('viewProfile', $recipient);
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
