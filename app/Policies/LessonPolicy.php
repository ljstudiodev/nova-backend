<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Auth;

class LessonPolicy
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
    public function show(User $user, Lesson $lesson): bool
    {
        $course = $this->courseOf($lesson);

        if (!$course) {
            return $user->hasAnyRole([
                RoleNames::ADMIN->value,
                RoleNames::DEVELOPER->value,
            ]);
        }

        if ($user->hasRole(RoleNames::STUDENT->value)) {
            return $course->users()->where('user_has_courses.user_id', $user->id)->exists();
        }

        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $course->instructor_id === $user->id
                || $course->users()->where('user_has_courses.user_id', $user->id)->exists();
        }

        if ($user->hasRole(RoleNames::MANAGER->value)) {
            return $course->users()->where('users.customer_id', $user->customer_id)->exists();
        }

        if ($user->hasRole(RoleNames::DIRECTOR->value)) {
            return $course->users()->where('users.tenant_id', $user->tenant_id)->exists();
        }

        return $user->hasAnyRole([
            RoleNames::ADMIN->value,
            RoleNames::DEVELOPER->value,
        ]);
    }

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
    public function update(User $user, Lesson $lesson): bool
    {
        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $this->courseOf($lesson)?->instructor_id === $user->id;
        }

        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Lesson $lesson): bool
    {
        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $this->courseOf($lesson)?->instructor_id === $user->id;
        }

        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ]);
    }

    /**
     * Curso da aula, mesmo que o node ou o curso tenham sofrido soft delete
     * (o delete nao faz cascata, entao a aula pode continuar ativa sob um pai inativo).
     */
    private function courseOf(Lesson $lesson): ?Course
    {
        return $lesson->node()->withTrashed()->first()?->course()->withTrashed()->first();
    }
}
