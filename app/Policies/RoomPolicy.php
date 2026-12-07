<?php

namespace App\Policies;

use App\Models\{Room, User};

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Room $room): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    public function deactivate(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    public function activate(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }
}
