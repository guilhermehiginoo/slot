<?php

namespace App\Http\Requests\Monitoring;

use App\Models\Slot;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $slot = $this->route('slot');

        return $slot === null
            ? $this->user()->can('create', [Slot::class, $this->route('classGroup')])
            : $this->user()->can('update', $slot);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $slot          = $this->route('slot');
        $currentRoomId = $slot instanceof Slot ? $slot->room_id : null;

        return [
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at'   => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'location'  => ['required', 'string', 'max:255'],
            'room_id'   => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')->where(fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->when($currentRoomId, fn (Builder $query, int $roomId) => $query->orWhere('id', $roomId))),
            ],
            'room_reservation_id' => [
                'nullable',
                'integer',
                Rule::exists('room_reservations', 'id')
                    ->where(fn (Builder $query) => $query
                        ->where('user_id', $this->user()->id)
                        ->whereNull('cancelled_at')),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'weeks'    => $this->isMethod('post') ? ['sometimes', 'required', 'integer', 'min:1', 'max:52'] : ['prohibited'],
        ];
    }
}
