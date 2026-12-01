<?php

namespace App\Actions\Monitoring;

use App\Models\{Booking, ClassMonitor, MonitorReview, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class CreateMonitorReview
{
    /**
     * @throws ValidationException
     */
    public function handle(User $student, Booking $booking, int $rating, ?string $comment): MonitorReview
    {
        return DB::transaction(function () use ($student, $booking, $rating, $comment): MonitorReview {
            User::query()->lockForUpdate()->findOrFail($student->id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            Gate::authorize('create', [MonitorReview::class, $lockedBooking]);

            $slot         = $lockedBooking->slot;
            $classMonitor = ClassMonitor::query()
                ->where('class_group_id', $slot->class_group_id)
                ->where('user_id', $slot->monitor_id)
                ->firstOrFail();
            $month = CarbonImmutable::now(Slot::TIMEZONE)->format('Y-m');

            $hasReceipt = DB::table('monitor_review_receipts')
                ->where('user_id', $student->id)
                ->where('class_monitor_id', $classMonitor->id)
                ->where('month', $month)
                ->exists();

            if ($hasReceipt) {
                throw ValidationException::withMessages([
                    'rating' => 'Você já avaliou esta monitoria este mês',
                ]);
            }

            DB::table('monitor_review_receipts')->insert([
                'user_id'          => $student->id,
                'class_monitor_id' => $classMonitor->id,
                'month'            => $month,
            ]);

            return MonitorReview::query()->create([
                'class_monitor_id' => $classMonitor->id,
                'month'            => $month,
                'rating'           => $rating,
                'comment'          => $comment,
            ]);
        }, attempts: 3);
    }
}
