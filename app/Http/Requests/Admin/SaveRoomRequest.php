<?php

namespace App\Http\Requests\Admin;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room
            ? Gate::allows('update', $room)
            : Gate::allows('create', Room::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['building', 'name'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => preg_replace('/\s+/u', ' ', trim($value))]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $room = $this->route('room');

        return [
            'building' => ['required', 'string', 'max:100'],
            'floor'    => ['required', 'integer', 'between:-10,100'],
            'name'     => [
                'bail',
                'required',
                'string',
                'max:100',
                Rule::unique('rooms', 'name')
                    ->where('building', $this->input('building'))
                    ->ignore($room instanceof Room ? $room : null),
            ],
            'type'     => ['required', Rule::in(['classroom', 'lab', 'study_room', 'auditorium'])],
            'capacity' => ['required', 'integer', 'between:1,1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'building.required' => 'Informe o prédio.',
            'floor.required'    => 'Informe o andar.',
            'name.required'     => 'Informe o nome ou número da sala.',
            'name.unique'       => 'Já existe uma sala com este prédio e nome',
            'type.required'     => 'Selecione o tipo da sala.',
            'capacity.required' => 'Informe a capacidade.',
        ];
    }
}
