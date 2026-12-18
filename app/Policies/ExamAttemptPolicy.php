<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ExamAttemptPolicy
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
    public function show(User $user, ExamAttempt $examAttempt): bool
    {
        if ($user->hasRole(RoleNames::STUDENT->value)){
            return $user->id === $examAttempt->user_id;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)){
            return $user->id === $examAttempt->user_id
                || $this->examCourse($examAttempt)?->instructor_id === $user->id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $examAttempt->user->tenant_id === $user->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $examAttempt->user->customer_id === $user->customer_id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(): bool
    {
        return Auth::check();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ExamAttempt $examAttempt): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value
        ])){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)){
            return $user->id === $examAttempt->user_id
                || $this->examCourse($examAttempt)?->instructor_id === $user->id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ExamAttempt $examAttempt): bool
    {
        if ($user->hasRole(RoleNames::STUDENT->value)){
            return false;
        }

        if ($user->hasRole(RoleNames::TRAINER->value)){
            return $this->examCourse($examAttempt)?->instructor_id === $user->id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $examAttempt->user->tenant_id === $user->tenant_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $examAttempt->user->customer_id === $user->customer_id;
        }

        return true;
    }

    /**
     * Resolve the course an exam belongs to, whether directly (course_id)
     * or through its node (node_id).
     */
    private function examCourse(ExamAttempt $examAttempt): ?Course
    {
        return $examAttempt->exam->course ?? $examAttempt->exam->node?->course;
    }
}
