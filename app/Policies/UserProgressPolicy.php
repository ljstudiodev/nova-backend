<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserProgress;
use Illuminate\Support\Facades\Auth;

class UserProgressPolicy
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
    public function show(User $user, UserProgress $userProgress): bool
    {
        if ($user->hasAnyRole([
            RoleNames::STUDENT->value,
            RoleNames::TRAINER->value
        ])){
            return $user->id === $userProgress->user_id;
        }

        if ($user->hasRole(RoleNames::MANAGER->value)){
            return $user->customer_id === $userProgress->user->customer_id;
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)){
            return $user->tenant_id === $userProgress->user->tenant_id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ?Lesson $lesson = null): bool
    {
        if ($user->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])) {
            return true;
        }

        // Aula não informada ou inexistente: deixa a validação responder 422.
        if (!$lesson) {
            return true;
        }

        $course = $lesson->node()->withTrashed()->first()?->course()->withTrashed()->first();

        return $course !== null
            && $course->users()->where('user_has_courses.user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, UserProgress $userProgress): bool
    {
        if (!$user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value
        ])){
            return $user->id === $userProgress->user_id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user): bool
    {
        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value
        ]);
    }
}
