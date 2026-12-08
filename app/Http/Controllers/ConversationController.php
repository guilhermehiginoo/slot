<?php

namespace App\Http\Controllers;

use App\Actions\Conversations\{MarkConversationRead, StartConversation};
use App\Models\{ClassGroup, ClassMonitor, Conversation, Course, Message, MonitorReview, Slot, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\{Inertia, Response};

class ConversationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Conversation::class);
        $viewer = $request->user();

        return Inertia::render('conversations/index', ['conversations' => $this->inbox($viewer)]);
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
            ->select(['id', 'conversation_id', 'user_id', 'body', 'created_at', 'edited_at', 'deleted_at'])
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
                'id'        => $message->id,
                'body'      => $message->isDeleted() ? null : $message->body,
                'mine'      => $message->user_id === $viewer->id,
                'sent_at'   => $message->created_at?->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'edited_at' => $message->edited_at?->setTimezone(Slot::TIMEZONE)->toIso8601String(),
                'deleted'   => $message->isDeleted(),
            ]),
            'reviewableClassGroups' => fn () => $this->reviewableClassGroups($viewer, $conversation),
            'conversations'         => fn () => $this->inbox($viewer, 'conversas'),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, array{id: int, participant: string, preview: string|null, unread: int, last_message_mine: bool, last_message_at: string|null}>
     */
    private function inbox(User $viewer, string $pageName = 'page'): LengthAwarePaginator
    {
        return Conversation::query()
            ->forParticipant($viewer)
            ->select(['id', 'user_one_id', 'user_two_id'])
            ->with(['userOne:id,name', 'userTwo:id,name', 'latestMessage:id,conversation_id,user_id,body,created_at,deleted_at'])
            ->withMax('messages as last_message_id', 'id')
            ->withCount(['messages as unread_count' => function (Builder $messages) use ($viewer): void {
                /** @var Builder<Message> $messages */
                $messages->unreadFor($viewer);
            }])
            ->orderByDesc('last_message_id')
            ->orderByDesc('id')
            ->paginate(15, pageName: $pageName)
            ->withQueryString()
            ->through(fn (Conversation $conversation) => [
                'id'                => $conversation->id,
                'participant'       => $conversation->otherParticipant($viewer)->name,
                'preview'           => $this->preview($conversation->latestMessage),
                'unread'            => $conversation->unread_count,
                'last_message_mine' => $conversation->latestMessage?->user_id === $viewer->id,
                'last_message_at'   => $conversation->latestMessage?->created_at?->setTimezone(Slot::TIMEZONE)->toIso8601String(),
            ]);
    }

    private function preview(?Message $message): ?string
    {
        return match (true) {
            $message === null     => null,
            $message->isDeleted() => 'Mensagem apagada',
            default               => Str::limit($message->body, 120),
        };
    }

    /**
     * @return list<array{id: int, code: string, number: string, name: string}>|null
     */
    private function reviewableClassGroups(User $viewer, Conversation $conversation): ?array
    {
        if ($viewer->cannot('createFromConversation', [MonitorReview::class, $conversation])) {
            return null;
        }

        return ClassGroup::query()
            ->select(['id', 'course_id', 'number'])
            ->whereIn('id', ClassMonitor::query()->reviewableFor($conversation->otherParticipantId($viewer))->select('class_group_id'))
            ->with('course:id,code,name')
            ->orderBy(Course::select('code')->whereColumn('courses.id', 'class_groups.course_id'))
            ->orderBy('number')
            ->get()
            ->map(fn (ClassGroup $classGroup) => [
                'id'     => $classGroup->id,
                'code'   => $classGroup->course->code,
                'number' => $classGroup->number,
                'name'   => $classGroup->course->name,
            ])
            ->values()
            ->all();
    }
}
