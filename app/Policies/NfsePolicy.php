<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Nfse;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class NfsePolicy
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
    public function show(User $user, Nfse $nfse): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value,
        ])){
            return $user->id === $nfse->payment->user_id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $user->tenant_id === $nfse->payment->user->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->customer_id === $nfse->payment->user->customer_id;
        }

        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);
    }

    public function create(): bool
    {
        return Auth::check();
    }

    public function cancel(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);

    }
}
