<?php

namespace App\Http\Requests\Monitoring;

use App\Models\MonitorReview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreMonitorReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', [MonitorReview::class, $this->route('booking')]);

        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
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
            'rating.required'            => 'Selecione uma nota.',
            'rating.integer'             => 'A nota deve ser um número inteiro.',
            'rating.between'             => 'A nota deve estar entre 1 e 5.',
            'comment.max'                => 'O comentário pode ter no máximo 500 caracteres.',
            'confirm_anonymity.accepted' => 'Confirme que a avaliação é anônima e não pode ser editada nem apagada.',
        ];
    }
}
