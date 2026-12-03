<?php

namespace App\Http\Controllers;

use App\Actions\Conversations\StartConversation;
use App\Models\{Conversation, Message, Slot, User};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Inertia\{Inertia, Response};

class ConversationController extends Controller
{
    public function store(Request $request, User $user, StartConversation $startConversation): RedirectResponse
    {
        Gate::authorize('create', [Conversation::class, $user]);

        $conversation = $startConversation->handle($request->user(), $user);

        return to_route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): Response
    {
        Gate::authorize('view', $conversation);

        $viewer = $request->user();
        $conversation->load(['userOne:id,name', 'userTwo:id,name']);
        $participant = $conversation->otherParticipant($viewer);

        $messages = $conversation->messages()
            ->select(['id', 'conversation_id', 'user_id', 'body', 'created_at'])
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $messages->setCollection($messages->getCollection()->reverse()->values());

        return Inertia::render('conversations/show', [
            'conversation' => ['id' => $conversation->id],
            'participant'  => [
                'id'              => $participant->id,
                'name'            => $participant->name,
                'profile_visible' => User::query()->whereKey($participant->id)->listedInDirectory()->exists(),
            ],
            'messages' => $messages->through(fn (Message $message) => [
                'id'      => $message->id,
                'body'    => $message->body,
                'mine'    => $message->user_id === $viewer->id,
                'sent_at' => $message->created_at?->setTimezone(Slot::TIMEZONE)->toIso8601String(),
            ]),
        ]);
    }
}
