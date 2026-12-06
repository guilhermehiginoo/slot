<?php

namespace App\Http\Requests\Rooms;

use App\Models\{Room, RoomReservation};
use Illuminate\Foundation\Http\FormRequest;

class ShowRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room
            && $this->user()->can('viewSchedule', RoomReservation::class)
            && $this->user()->can('view', $room);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'week' => ['sometimes', 'date_format:Y-m-d'],
        ];
    }
}
