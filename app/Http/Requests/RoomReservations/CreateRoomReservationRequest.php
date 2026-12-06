<?php

namespace App\Http\Requests\RoomReservations;

use App\Models\RoomReservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateRoomReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', RoomReservation::class);
    }

    /** @return array<string, list<string|Rule>> */
    public function rules(): array
    {
        return [
            'room_id'   => ['required', 'integer', Rule::exists('rooms', 'id')],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at'   => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'purpose'   => ['nullable', 'string', 'max:255'],
        ];
    }
}
