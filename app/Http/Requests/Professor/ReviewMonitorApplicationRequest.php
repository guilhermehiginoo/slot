<?php

namespace App\Http\Requests\Professor;

use App\Enums\MonitorApplicationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewMonitorApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('review', $this->route('monitorApplication'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(MonitorApplicationStatus::class)->only([
                MonitorApplicationStatus::Approved,
                MonitorApplicationStatus::Rejected,
            ])],
            'rejection_reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required_if' => 'Informe o motivo da recusa.',
            'rejection_reason.max'         => 'O motivo deve ter no máximo 500 caracteres.',
        ];
    }
}
