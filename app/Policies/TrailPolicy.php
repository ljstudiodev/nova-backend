<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Trail;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TrailPolicy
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
    public function show(User $user, Trail $trail): bool
    {
        if (!$user->hasAnyRole([RoleNames::DEVELOPER->value, RoleNames::ADMIN->value])){
            return $trail->creator->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]) || $trail->creator->id === $user->id;
        }

        return true;
    }

    public function create(){
        return Auth::check();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Trail $trail): bool
    {
        if (!$user->hasAnyRole([RoleNames::DEVELOPER->value, RoleNames::ADMIN->value])){
            return $trail->creator->id === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Trail $trail): bool
    {
        if (!$user->hasAnyRole([RoleNames::DEVELOPER->value, RoleNames::ADMIN->value])){
            return $trail->creator->id === $user->id;
        }

        return true;

    }
}
