<?php

namespace App\Policies;

use App\Models\{Message, User};

class MessagePolicy
{
    public function update(User $user, Message $message): bool
    {
        return $this->ownsLiveMessage($user, $message);
    }

    public function delete(User $user, Message $message): bool
    {
        return $this->ownsLiveMessage($user, $message);
    }

    private function ownsLiveMessage(User $user, Message $message): bool
    {
        return $message->user_id === $user->id
            && !$message->isDeleted()
            && $message->conversation->hasParticipant($user);
    }
}
