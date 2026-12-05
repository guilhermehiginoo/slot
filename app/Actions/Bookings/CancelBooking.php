<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingChanged;
use Illuminate\Support\Facades\{Config, DB};
use Illuminate\Validation\ValidationException;

class CancelBooking
{
    public function handle(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            $slot = $booking->slot()->lockForUpdate()->firstOrFail();

            if ($slot->cancelled_at !== null) {
                throw ValidationException::withMessages([
                    'booking' => 'Este horário já foi cancelado pelo monitor.',
                ]);
            }

            $noticeHours = Config::integer('bookings.cancellation_notice_hours');
            $deadline    = $slot->starts_at->subHours($noticeHours);

            if (now()->greaterThan($deadline)) {
                $unit = $noticeHours === 1 ? 'hora' : 'horas';

                throw ValidationException::withMessages([
                    'booking' => "Agendamentos só podem ser cancelados até {$noticeHours} {$unit} antes",
                ]);
            }

            $updated = Booking::query()
                ->whereKey($booking->id)
                ->where('status', BookingStatus::Confirmed)
                ->update(['status' => BookingStatus::Cancelled]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'booking' => 'Apenas agendamentos confirmados podem ser cancelados.',
                ]);
            }

            $slot->monitor()->firstOrFail()->notify(new BookingChanged($slot, 'Agendamento de monitoria cancelado'));
        }, attempts: 3);
    }
}
