<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Node;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class NodePolicy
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
    public function show(User $user, Node $node): bool
    {
        $course = $node->course()->withTrashed()->first();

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
    public function update(User $user, Node $node): bool
    {
        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $node->course()->withTrashed()->first()?->instructor_id === $user->id;
        }

        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ]);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Node $node): bool
    {
        if ($user->hasRole(RoleNames::TRAINER->value)) {
            return $node->course()->withTrashed()->first()?->instructor_id === $user->id;
        }

        return $user->hasAnyRole([
            RoleNames::DEVELOPER->value,
            RoleNames::ADMIN->value,
        ]);
    }
}
