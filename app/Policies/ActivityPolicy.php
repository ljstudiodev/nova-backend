<?php

namespace App\Policies;

use Illuminate\Support\Facades\Auth;

class ActivityPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function list(): bool
    {
        return Auth::check();
    }
}
