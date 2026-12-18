<?php

namespace App\Actions\Contracts;

use App\Models\User;

interface ResolveCourseSupervisorActionInterface
{
    public function execute(User $user): ?int;
}
