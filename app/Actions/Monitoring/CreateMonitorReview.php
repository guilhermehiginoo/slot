<?php

namespace App\Actions\Monitoring;

use App\Models\{Booking, ClassMonitor, MonitorReview, User};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class CreateMonitorReview
{
    public function __construct(private RecordMonitorReview $recordMonitorReview)
    {
    }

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

            return $this->recordMonitorReview->handle($student, $classMonitor, $rating, $comment);
        }, attempts: 3);
    }
}
