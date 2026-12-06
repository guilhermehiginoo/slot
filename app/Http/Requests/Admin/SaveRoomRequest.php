<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoomType;
use App\Models\Room;
use App\Support\RoomCsvParser;
use Closure;
use Illuminate\Database\Eloquent\Builder;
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
                function (string $attribute, mixed $value, Closure $fail) use ($room): void {
                    $key = RoomCsvParser::comparisonKey((string) $this->input('building'), (string) $value);

                    $exists = Room::query()
                        ->when($room instanceof Room, fn (Builder $query) => $query->whereKeyNot($room->id))
                        ->get(['id', 'building', 'name'])
                        ->contains(fn (Room $existing): bool => RoomCsvParser::comparisonKey($existing->building, $existing->name) === $key);

                    if ($exists) {
                        $fail('Já existe uma sala com este prédio e nome');
                    }
                },
            ],
            'type'     => ['required', Rule::enum(RoomType::class)],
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
            'type.required'     => 'Selecione o tipo da sala.',
            'capacity.required' => 'Informe a capacidade.',
        ];
    }
}
