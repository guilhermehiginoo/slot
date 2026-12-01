<?php

namespace App\Policies;

use App\Models\{MonitorApplication, User};

class MonitorApplicationPolicy
{
    public function review(User $user, MonitorApplication $application): bool
    {
        return $user->can('manageMonitors', $application->classGroup);
    }
}
