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
        return $booking->user_id === $user->id
            && Booking::query()->whereKey($booking->id)->eligibleForMonitorReview()->exists();
    }
}
