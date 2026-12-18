<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DashboardPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
        ]);
    }
}
