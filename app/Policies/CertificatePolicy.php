<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Spatie\Permission\Models\Role;

class CertificatePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function show(User $user, Certificate $certificate): bool
    {
        if ($user->hasAnyRole([RoleNames::TRAINER->value, RoleNames::MANAGER->value, RoleNames::DIRECTOR->value])){
            return $user->id === $certificate->course->supervisor_id;
        }

        if ($user->hasRole(RoleNames::STUDENT->value)){
            return $user->id === $certificate->user_id;
        }

        return $user->hasAnyRole([RoleNames::DEVELOPER->value, RoleNames::ADMIN->value]);
    }

    public function list(User $user): bool{
        return true;
    }

    public function update(User $user, Certificate $certificate): bool{
        if ($user->hasAnyRole([RoleNames::TRAINER->value, RoleNames::MANAGER->value, RoleNames::DIRECTOR->value])){
            return $user->id === $certificate->course->supervisor_id;
        }

        return $user->hasAnyRole([RoleNames::DEVELOPER->value, RoleNames::ADMIN->value]);
    }

    public function delete(User $user, Certificate $certificate): bool{
        if ($user->hasAnyRole([RoleNames::TRAINER->value, RoleNames::MANAGER->value, RoleNames::DIRECTOR->value])){
            return $user->id === $certificate->course->supervisor_id;
        }

        return $user->hasAnyRole([RoleNames::DEVELOPER->value, RoleNames::ADMIN->value]);
    }
}
