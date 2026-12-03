<?php

namespace App\Http\Controllers;

use App\Actions\Conversations\SendMessage;
use App\Http\Requests\Conversations\StoreMessageRequest;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    public function store(StoreMessageRequest $request, Conversation $conversation, SendMessage $sendMessage): RedirectResponse
    {
        $sendMessage->handle($request->user(), $conversation, $request->string('body')->value());

        return back();
    }
}
