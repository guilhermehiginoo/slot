<?php

namespace App\Actions\Monitoring;

use App\Enums\BookingStatus;
use App\Models\{Slot, User};
use App\Notifications\BookingChanged;
use Illuminate\Support\Facades\{DB, Notification};

class CancelSlot
{
    public function handle(Slot $slot): void
    {
        DB::transaction(function () use ($slot): void {
            User::query()->lockForUpdate()->findOrFail($slot->monitor_id);
            $updated = Slot::query()->active()->whereKey($slot->id)->update(['cancelled_at' => now()]);

            if ($updated === 0) {
                return;
            }

            $confirmed  = $slot->bookings()->where('status', BookingStatus::Confirmed);
            $studentIds = (clone $confirmed)->pluck('user_id');
            $confirmed->update(['status' => BookingStatus::Cancelled]);

            $students = User::query()->whereKey($studentIds->all())->get();
            Notification::send($students, new BookingChanged($slot, 'Horário de monitoria cancelado'));
        }, attempts: 3);
    }
}
