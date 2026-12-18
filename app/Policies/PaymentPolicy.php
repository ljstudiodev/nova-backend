<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PaymentPolicy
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
    public function show(User $user, Payment $payment): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value,
        ])){
            return $user->id === $payment->user_id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $user->tenant_id === $payment->user->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->customer_id === $payment->user->customer_id;
        }

        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);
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
    public function cancel(User $user, Payment $payment): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value
        ])){
            return $user->id === $payment->user_id;
        }

        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);
    }
}
