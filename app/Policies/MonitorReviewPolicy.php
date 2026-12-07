<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\{Booking, ClassMonitor, Conversation, Slot, User};
use Carbon\CarbonImmutable;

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

    public function createFromConversation(User $user, Conversation $conversation): bool
    {
        if ($user->role !== Role::Student || !$conversation->hasParticipant($user)) {
            return false;
        }

        $monitorId = $conversation->otherParticipantId($user);

        return ClassMonitor::query()->reviewableFor($monitorId)->exists()
            && $conversation->messages()
                ->where('user_id', $monitorId)
                ->where('created_at', '>=', CarbonImmutable::now(Slot::TIMEZONE)->startOfMonth()->utc())
                ->exists();
    }
}
