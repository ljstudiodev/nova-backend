<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::DIRECTOR->value,
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user, Customer $customer): bool
    {
        if ($user->hasAnyRole([
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value,
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $customer->tenant_id === $user->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $customer->id === $user->customer_id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::DIRECTOR->value,
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Customer $customer): bool
    {
        if ($user->hasAnyRole([
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value,
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $customer->tenant_id === $user->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $customer->id === $user->customer_id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Customer $customer): bool
    {
        if ($user->hasAnyRole([
            RoleNames::MANAGER->value,
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value,
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $customer->tenant_id === $user->tenant_id;
        }

        return true;
    }
}
