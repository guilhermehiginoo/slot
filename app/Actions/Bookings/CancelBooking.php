<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;

class CancelBooking
{
    public function handle(Booking $booking): void
    {
        $noticeHours = Config::integer('bookings.cancellation_notice_hours');
        $deadline    = $booking->slot()->firstOrFail()->starts_at->subHours($noticeHours);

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
    }
}
