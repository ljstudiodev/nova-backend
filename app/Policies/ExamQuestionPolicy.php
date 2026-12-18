<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\ExamQuestion;
use App\Models\User;

class ExamQuestionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::TRAINER->value,
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function show(User $user, ExamQuestion $examQuestion): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $examQuestion->exam->created_by === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::TRAINER->value,
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ExamQuestion $examQuestion): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $examQuestion->exam->created_by === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ExamQuestion $examQuestion): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
            RoleNames::TRAINER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $examQuestion->exam->created_by === $user->id;
        }

        return true;
    }
}
