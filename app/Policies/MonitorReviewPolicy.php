<?php

namespace App\Policies;

use App\Models\User;

class MonitorReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->monitoredClassGroups()->exists();
    }
}
