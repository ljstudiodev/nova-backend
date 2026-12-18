<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ExamPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user, Exam $exam): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value,
            RoleNames::STUDENT->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::STUDENT->value)){
            $courseId = $exam->course_id ?? $exam->node?->course_id;

            return $exam->is_active
                && $courseId
                && $user->courses->contains('id', $courseId);
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $exam->created_by === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Exam $exam): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $exam->created_by === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Exam $exam): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $exam->created_by === $user->id;
        }

        return true;
    }
}
