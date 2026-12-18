<?php

namespace App\Actions\Contracts;

use App\Models\Course;
use App\Models\User;

interface SubscriptionManagementActionInterface
{
    public function userCreate(User $user): void;
    public function userUpdate(User $updatedUser): void;
    public function userDelete(User $deletedUser): void;
    public function userEnrollment(User $enrolledUser): void;
}
