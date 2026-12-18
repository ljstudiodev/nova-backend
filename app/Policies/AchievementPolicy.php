<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AchievementPolicy
{
    public function list(): bool{
        return Auth::check();
    }

    public function show(): bool{
        return Auth::check();
    }

    public function create(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }
    public function update(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    public function delete(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }


    public function updateSeenAt(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value, RoleNames::STUDENT->value]);
    }

}
