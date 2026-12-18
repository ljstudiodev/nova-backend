<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Preference;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PreferencePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(): bool
    {
        return Auth::check();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user, Preference $preference): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ])){
            return $user->id === $preference->user_id;
        } else {
            return true;
        }
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(): bool
    {
        return Auth::check();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Preference $preference): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ])){
            return $user->id === $preference->user_id;
        } else {
            return true;
        }
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Preference $preference): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ])){
            return $user->id === $preference->user_id;
        } else {
            return true;
        }
    }
}
