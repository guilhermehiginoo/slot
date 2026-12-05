<?php

namespace App\Http\Requests\RoomReservations;

use App\Models\RoomReservation;
use Illuminate\Foundation\Http\FormRequest;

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
}
