<?php

namespace App\Actions\RoomReservations;

use App\Models\RoomReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelRoomReservation
{
    public function handle(RoomReservation $roomReservation): void
    {
        DB::transaction(function () use ($roomReservation): void {
            $roomReservation = RoomReservation::query()
                ->lockForUpdate()
                ->findOrFail($roomReservation->id);

            if ($roomReservation->cancelled_at !== null) {
                return;
            }

            if ($roomReservation->slots()->active()->exists()) {
                throw ValidationException::withMessages([
                    'roomReservation' => 'Cancele o horário de monitoria antes de cancelar esta reserva',
                ]);
            }

            $roomReservation->update(['cancelled_at' => now()->utc()]);
        }, attempts: 3);
    }
}
