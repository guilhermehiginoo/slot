<?php

namespace App\Http\Requests\RoomReservations;

use App\Models\{RoomReservation, Slot};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SearchAvailableRoomsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('search', RoomReservation::class);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'starts_at' => ['sometimes', 'required_with:ends_at,capacity', 'date_format:Y-m-d\TH:i'],
            'ends_at'   => ['sometimes', 'required_with:starts_at,capacity', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'capacity'  => ['sometimes', 'required_with:starts_at,ends_at', 'integer', 'min:1', 'max:2147483647'],
            'building'  => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $startsAt = $this->input('starts_at');

                if (!is_string($startsAt) || $validator->errors()->has('starts_at')) {
                    return;
                }

                if (CarbonImmutable::parse($startsAt, Slot::TIMEZONE)->lessThanOrEqualTo(now(Slot::TIMEZONE))) {
                    $validator->errors()->add('starts_at', 'O horário precisa começar no futuro');
                }
            },
        ];
    }
}
