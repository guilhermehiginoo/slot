<?php

namespace App\Http\Requests\People;

use Illuminate\Foundation\Http\FormRequest;

class IndexPeopleRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role'   => ['nullable', 'in:professor,monitor'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => 'A busca pode ter no máximo 100 caracteres.',
            'role.in'    => 'Escolha professores ou monitores.',
        ];
    }

    public function search(): ?string
    {
        return $this->string('search')->trim()->value() ?: null;
    }

    public function role(): ?string
    {
        return $this->string('role')->value() ?: null;
    }
}
