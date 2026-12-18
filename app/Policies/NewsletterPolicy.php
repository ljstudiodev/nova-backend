<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Auth;

class NewsletterPolicy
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
    public function show(User $user, Newsletter $newsletter): bool
    {
        if ($user->hasRole(RoleNames::STUDENT->value)){
            return $newsletter->is_active && $this->isSubscribed($user, $newsletter);
        }

        if ($user->hasRole(RoleNames::TRAINER->value)){
            return
                $newsletter->user_id === $user->id ||
                ($newsletter->is_active && $this->isSubscribed($user, $newsletter));
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return
                ($user->tenant_id && $newsletter->user->tenant_id === $user->tenant_id) ||
                ($newsletter->is_active && $this->isSubscribed($user, $newsletter));
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return
                ($user->customer_id && $newsletter->user->customer_id === $user->customer_id) ||
                ($newsletter->is_active && $this->isSubscribed($user, $newsletter));
        }

        return true;
    }

    /**
     * Whether the user has an active subscription to the newsletter's publisher.
     * Soft deleted subscriptions (opt-out) are ignored by the model.
     */
    private function isSubscribed(User $user, Newsletter $newsletter): bool
    {
        return $newsletter->user
            ->subscriptionsPublisher()
            ->where('subscriptions.subscriber_id', $user->id)
            ->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
            RoleNames::TRAINER->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Newsletter $newsletter): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
        ])) {
            return $newsletter->user_id === $user->id;
        } else {
            return true;
        }
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Newsletter $newsletter): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
        ])) {
            return $newsletter->user_id === $user->id;
        } else {
            return true;
        }
    }
}
