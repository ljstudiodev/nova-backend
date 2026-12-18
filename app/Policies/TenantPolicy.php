<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;

class TenantPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(User $user): bool
    {
        return $user->hasANyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user): bool
    {
        return $user->hasANyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value
        ]);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasANyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->hasANyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value
        ]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user): bool
    {
        return $user->hasANyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value
        ]);
    }

}
