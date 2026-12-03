<?php

use App\Models\{Conversation, User};
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversations.{conversation}', fn (User $user, Conversation $conversation): bool => $user->can('view', $conversation));
