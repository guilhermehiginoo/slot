<?php

namespace App\Actions\Conversations;

use App\Events\MessageUpdated;
use App\Models\Message;

class DeleteMessage
{
    public function handle(Message $message): Message
    {
        $message->update(['body' => '', 'deleted_at' => now()]);

        rescue(fn () => MessageUpdated::dispatch($message));

        return $message;
    }
}
