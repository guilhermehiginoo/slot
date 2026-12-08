<?php

namespace App\Http\Requests\Conversations;

use Illuminate\Support\Facades\Gate;

class UpdateMessageRequest extends StoreMessageRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('message'));

        return true;
    }
}
