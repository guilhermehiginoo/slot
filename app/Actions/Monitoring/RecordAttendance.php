<?php

namespace App\Actions\Monitoring;

use App\Enums\BookingStatus;
use App\Models\{Booking, User};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class RecordAttendance
{
    public function handle(User $monitor, Booking $booking, BookingStatus $status): void
    {
        DB::transaction(function () use ($monitor, $booking, $status): void {
            $slot    = $booking->slot()->lockForUpdate()->firstOrFail();
            $current = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            Gate::forUser($monitor)->authorize('recordAttendance', $current);

            if ($slot->cancelled_at !== null || $current->status === BookingStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Não é possível registrar presença em um atendimento cancelado.',
                ]);
            }

            if ($slot->ends_at->isFuture()) {
                throw ValidationException::withMessages([
                    'status' => 'A presença só pode ser registrada depois do término do atendimento.',
                ]);
            }

            if (!in_array($status, [BookingStatus::Attended, BookingStatus::NoShow], true)) {
                throw ValidationException::withMessages(['status' => 'Selecione Atendido ou Faltou.']);
            }

            if ($current->status !== $status) {
                $current->update(['status' => $status]);
            }
        }, attempts: 3);
    }
}
