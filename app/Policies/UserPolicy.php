<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function viewProfile(User $user, User $person): Response
    {
        return User::query()->whereKey($person->id)->listedInDirectory()->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
