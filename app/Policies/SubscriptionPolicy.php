<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SubscriptionPolicy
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
    public function show(User $user, Subscription $subscription): bool
    {
        if ($user->hasRole(RoleNames::TRAINER->value)){
            return $subscription->publisher_id === $user->id || $subscription->subscriber_id === $user->id;
        }

        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
        ])) {
            return $user->id === $subscription->subscriber_id;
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
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
        ]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Subscription $subscription): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
            RoleNames::TRAINER->value
        ])) {
            return $user->id === $subscription->subscriber_id;
        }

        return true;
    }
}
