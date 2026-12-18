<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;
use App\Models\UserWishList;
use Illuminate\Support\Facades\Auth;

class UserWishListPolicy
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
    public function show(User $user, UserWishList $userWishList): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ])){
            return $user->id === $userWishList->user_id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(): bool
    {
        return Auth::check();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, UserWishList $userWishList): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ])){
            return $user->id === $userWishList->user_id;
        }

        return true;
    }

}
