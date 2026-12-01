<?php

namespace App\Http\Requests\Monitoring;

use App\Models\ClassGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ApplyForMonitoringRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('applyForMonitoring', $this->classGroup());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.max' => 'A mensagem deve ter no máximo 500 caracteres.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $classGroup = $this->classGroup();
                $studentId  = $this->user()?->id;

                if ($classGroup->monitors()->whereKey($studentId)->exists()) {
                    $validator->errors()->add('application', 'Você já é monitor desta turma.');
                } elseif ($classGroup->monitorApplications()->pending()->where('user_id', $studentId)->exists()) {
                    $validator->errors()->add('application', 'Você já tem uma solicitação pendente para esta turma');
                }
            },
        ];
    }

    public function classGroup(): ClassGroup
    {
        /** @var ClassGroup */
        return $this->route('classGroup');
    }
}
