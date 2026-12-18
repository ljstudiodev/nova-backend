<?php

namespace App\Policies;

use App\Enums\RoleNames;
use App\Models\Preference;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class MostAcquiredCoursePolicy
{

    /**
     * Determine whether the user can delete the model.
     */
    public function list(): bool
    {
        return Auth::check();
    }
}
