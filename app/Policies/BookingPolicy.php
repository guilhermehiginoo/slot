<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\{Booking, Course, Slot, User};
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    public function viewUpcoming(User $user): bool
    {
        return $user->role === Role::Student && $user->monitoredClassGroups()->exists();
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user, Slot $slot): Response
    {
        $isActiveCourse = Course::query()
            ->active()
            ->whereRelation('classGroups', 'id', $slot->class_group_id)
            ->exists();

        return $isActiveCourse ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->id === $booking->user_id;
    }
}
