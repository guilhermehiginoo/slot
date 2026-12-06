<?php

namespace App\Http\Requests\Monitoring;

use App\Models\{ClassMonitor, Conversation, MonitorReview};
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreConversationMonitorReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('createFromConversation', [MonitorReview::class, $this->conversation()]);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $monitorId = $this->conversation()->otherParticipantId($this->user());

        return [
            'class_group_id' => [
                'required',
                'integer',
                Rule::in(ClassMonitor::query()->reviewableFor($monitorId)->pluck('class_group_id')->all()),
            ],
            'rating'            => ['required', 'integer', 'between:1,5'],
            'comment'           => ['nullable', 'string', 'max:500'],
            'confirm_anonymity' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'class_group_id.required'    => 'Selecione uma turma em que a pessoa é monitora.',
            'class_group_id.integer'     => 'Selecione uma turma em que a pessoa é monitora.',
            'class_group_id.in'          => 'Selecione uma turma em que a pessoa é monitora.',
            'rating.required'            => 'Selecione uma nota.',
            'rating.integer'             => 'A nota deve ser um número inteiro.',
            'rating.between'             => 'A nota deve estar entre 1 e 5.',
            'comment.max'                => 'O comentário pode ter no máximo 500 caracteres.',
            'confirm_anonymity.accepted' => 'Confirme que a avaliação é anônima e não pode ser editada nem apagada.',
        ];
    }

    public function conversation(): Conversation
    {
        /** @var Conversation */
        return $this->route('conversation');
    }
}
