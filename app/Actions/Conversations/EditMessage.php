<?php

namespace App\Actions\Conversations;

use App\Events\MessageUpdated;
use App\Models\Message;

class EditMessage
{
    public function handle(Message $message, string $body): Message
    {
        if ($message->body === $body) {
            return $message;
        }

        $message->update(['body' => $body, 'edited_at' => now()]);

        rescue(fn () => MessageUpdated::dispatch($message));

        return $message;
    }
}
