<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;

class AchievementCriteriaPolicy
{
    public function list(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
    }

    public function show(User $user): bool{
        return $user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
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

}
