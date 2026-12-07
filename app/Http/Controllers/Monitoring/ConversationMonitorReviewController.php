<?php

namespace App\Http\Controllers\Monitoring;

use App\Actions\Monitoring\CreateMonitorReviewFromConversation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitoring\StoreConversationMonitorReviewRequest;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ConversationMonitorReviewController extends Controller
{
    public function store(StoreConversationMonitorReviewRequest $request, Conversation $conversation, CreateMonitorReviewFromConversation $createMonitorReview): RedirectResponse
    {
        $comment = $request->validated('comment');

        $createMonitorReview->handle(
            $request->user(),
            $conversation,
            $request->integer('class_group_id'),
            $request->integer('rating'),
            is_string($comment) ? $comment : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Avaliação enviada']);

        return back();
    }
}
