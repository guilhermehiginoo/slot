<?php

namespace App\Policies;

use App\Models\{Booking, User};

class MonitorReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->monitoredClassGroups()->exists();
    }

    public function create(User $user, Booking $booking): bool
    {
        if ($booking->user_id !== $user->id) {
            return false;
        }

        return Booking::query()
            ->eligibleForMonitorReview(
                $user,
                $booking->slot->class_group_id,
                $booking->slot->monitor_id,
            )
            ->exists();
    }
}
