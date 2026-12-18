<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Preference;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CoursePolicy
{
    public function list(): bool {
        return Auth::check();
    }

    public function show(User $user, Course $course): bool{
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value
        ])){
            return $course->is_active;
        }

        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
            RoleNames::TRAINER->value
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Course $course): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)){
            return $course->instructor_id === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Course $course): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)){
            return $course->instructor_id === $user->id;
        }

        return true;
    }
}
