<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\{RoomReservation, User};

class RoomReservationPolicy
{
    public function search(User $user): bool
    {
        return $this->canManageReservations($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageReservations($user);
    }

    public function viewSchedule(User $user): bool
    {
        return true;
    }

    public function cancel(User $user, RoomReservation $roomReservation): bool
    {
        return $roomReservation->user_id === $user->id;
    }

    private function canManageReservations(User $user): bool
    {
        return $user->role === Role::Professor
            || ($user->role === Role::Student && $user->monitoredClassGroups()->exists());
    }
}
