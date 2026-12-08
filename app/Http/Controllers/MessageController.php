<?php

namespace App\Http\Controllers;

use App\Actions\Conversations\{DeleteMessage, EditMessage, SendMessage};
use App\Http\Requests\Conversations\{StoreMessageRequest, UpdateMessageRequest};
use App\Models\{Conversation, Message};
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function store(StoreMessageRequest $request, Conversation $conversation, SendMessage $sendMessage): RedirectResponse
    {
        $sendMessage->handle($request->user(), $conversation, $request->string('body')->value());

        return back();
    }

    public function update(UpdateMessageRequest $request, Conversation $conversation, Message $message, EditMessage $editMessage): RedirectResponse
    {
        $editMessage->handle($message, $request->string('body')->value());

        return back();
    }

    public function destroy(Conversation $conversation, Message $message, DeleteMessage $deleteMessage): RedirectResponse
    {
        Gate::authorize('delete', $message);

        $deleteMessage->handle($message);

        return back();
    }
}
