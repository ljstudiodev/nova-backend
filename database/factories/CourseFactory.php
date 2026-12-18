<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(3) . ' ' . uniqid(),
            'course_dependency_id' => null,
            'training_id' => Training::factory(),
            'created_by' => User::factory()->withRole(RoleNames::ADMIN->value),
            'instructor_id' => User::factory()->withRole(RoleNames::TRAINER->value),
            'supervisor_id' => User::factory()->withRole(RoleNames::ADMIN->value),
            'price' => $this->faker->numberBetween(0, 50000),
            'workload' => $this->faker->numberBetween(1, 80),
            'is_active' => true,
        ];
    }
}
