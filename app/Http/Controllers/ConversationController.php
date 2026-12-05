<?php

namespace App\Http\Controllers;

use App\Actions\Conversations\{MarkConversationRead, StartConversation};
use App\Models\{Conversation, Message, Slot, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\{Inertia, Response};

class ConversationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Conversation::class);
        $viewer = $request->user();

        $conversations = Conversation::query()
            ->forParticipant($viewer)
            ->select(['id', 'user_one_id', 'user_two_id'])
            ->with(['userOne:id,name', 'userTwo:id,name', 'latestMessage:id,conversation_id,body'])
            ->withMax('messages as last_message_id', 'id')
            ->withCount(['messages as unread_count' => function (Builder $messages) use ($viewer): void {
                /** @var Builder<Message> $messages */
                $messages->unreadFor($viewer);
            }])
            ->orderByDesc('last_message_id')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (Conversation $conversation) => [
                'id'          => $conversation->id,
                'participant' => $conversation->otherParticipant($viewer)->name,
                'preview'     => $conversation->latestMessage === null ? null : Str::limit($conversation->latestMessage->body, 120),
                'unread'      => $conversation->unread_count,
            ]);

        return Inertia::render('conversations/index', ['conversations' => $conversations]);
    }

    public function store(Request $request, User $user, StartConversation $startConversation): RedirectResponse
    {
        Gate::authorize('create', [Conversation::class, $user]);

        $conversation = $startConversation->handle($request->user(), $user);

        return to_route('conversations.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation, MarkConversationRead $markRead): Response
    {
        Gate::authorize('view', $conversation);

        $viewer = $request->user();

        if (!$request->prefetch()) {
            $markRead->handle($conversation, $viewer);
        }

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
                'profile_visible' => $viewer->can('viewProfile', $participant),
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
