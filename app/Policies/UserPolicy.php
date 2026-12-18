<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(User $user): bool
    {
        return !$user->hasAnyRole([
            RoleNames::STUDENT->value,
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user, User $model): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value
        ])) {
            return $user->id === $model->id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)) {
            return $user->id === $model->id
                || ($user->tenant_id === $model->tenant_id && $user->roles->first()->id < $model->roles->first()->id);
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->id === $model->id
                || ($user->customer_id === $model->customer_id && $user->roles->first()->id < $model->roles->first()->id);
        }

        if ($user->hasRole(RoleNames::ADMIN->value)){
            return $user->roles->first()->id <= $model->roles->first()->id;
        }

        return true;
    }

    public function profile(User $user, User $model): bool{
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value
        ])) {
            return $user->tenant_id === $model->tenant_id && $user->customer_id === $model->customer_id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)) {
            return $user->tenant_id === $model->tenant_id || (!$model->tenant_id && !$model->customer_id);
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->customer_id === $model->customer_id || (!$model->tenant_id && !$model->customer_id);
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
            RoleNames::MANAGER->value,
            RoleNames::DIRECTOR->value
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value
        ])) {
            return $user->id === $model->id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)) {
            return $user->id === $model->id
                || ($user->tenant_id === $model->tenant_id && $user->roles->first()->id < $model->roles->first()->id);
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->id === $model->id
                || ($user->customer_id === $model->customer_id && $user->roles->first()->id < $model->roles->first()->id);
        }

        if ($user->hasRole(RoleNames::ADMIN->value)){
            return $user->roles->first()->id <= $model->roles->first()->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value
        ])) {
            return false;
        }

        // Admin e Developer tambem pertencem a um tenant, mas ficam fora do alcance de Director/Manager
        if ($user->hasAnyRole([RoleNames::DIRECTOR->value, RoleNames::MANAGER->value])
            && $model->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])) {
            return false;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)) {
            return $user->tenant_id === $model->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->customer_id === $model->customer_id;
        }

        return true;
    }

    public function hardDelete(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }
}
