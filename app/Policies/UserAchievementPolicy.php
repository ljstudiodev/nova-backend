<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\User;

class UserAchievementPolicy
{
    public function list(User $user){
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
            RoleNames::STUDENT->value
        ]);
    }
}
