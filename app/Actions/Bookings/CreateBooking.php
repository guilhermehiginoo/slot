<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Models\{Booking, Slot, User};
use App\Notifications\BookingChanged;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateBooking
{
    /**
     * @throws ValidationException
     */
    public function handle(User $student, Slot $slot, ?string $subject = null): Booking
    {
        $normalizedSubject = $subject !== null && trim($subject) !== '' ? $subject : null;

        return DB::transaction(function () use ($student, $slot, $normalizedSubject): Booking {
            User::query()->lockForUpdate()->findOrFail($student->id);
            $lockedSlot = Slot::query()->lockForUpdate()->findOrFail($slot->id);

            if ($lockedSlot->cancelled_at !== null || $lockedSlot->starts_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['slot' => 'Este horário não está mais disponível']);
            }

            if ($lockedSlot->monitor_id === $student->id) {
                throw ValidationException::withMessages(['slot' => 'Você não pode agendar o seu próprio horário']);
            }

            $hasConflict = $student->bookings()
                ->active()
                ->whereHas('slot', fn (Builder $query) => $query
                    ->active()
                    ->where('starts_at', '<', $lockedSlot->ends_at)
                    ->where('ends_at', '>', $lockedSlot->starts_at))
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages(['slot' => 'Você já tem um agendamento neste horário']);
            }

            if ($lockedSlot->activeBookings()->count() >= $lockedSlot->capacity) {
                throw ValidationException::withMessages(['slot' => 'Este horário está lotado']);
            }

            $booking = Booking::query()->create([
                'slot_id' => $lockedSlot->id,
                'user_id' => $student->id,
                'subject' => $normalizedSubject,
                'status'  => BookingStatus::Confirmed,
            ]);

            $lockedSlot->monitor()->firstOrFail()->notify(new BookingChanged($lockedSlot, 'Novo agendamento de monitoria'));

            return $booking;
        }, attempts: 3);
    }
}
