<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;

class ApiExceptionPolicy
{
    /**
     * Create a new policy instance.
     */
    public function list(User $user): bool
    {
        return $user->hasRole(RoleNames::DEVELOPER);
    }
}
