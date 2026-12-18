<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\UserWishList>
 */
class UserWishListFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->withRole(RoleNames::STUDENT->value),
            'course_id' => Course::factory(),
        ];
    }
}
