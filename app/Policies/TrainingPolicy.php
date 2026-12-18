<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Training;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Auth;

class TrainingPolicy
{
    public function list(){
        return Auth::check();
    }

    public function show(){
        return Auth::check();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user): bool
    {
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

}
