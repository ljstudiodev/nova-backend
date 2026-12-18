<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Node;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Node>
 */
class ExamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(3),
            'description' => $this->faker->sentence(3),
            'created_by' => User::factory()->withRole(RoleNames::TRAINER->value)->create(),
            'node_id' => null,
            'course_id' => null,
            'duration_minutes' => $this->faker->randomDigit(),
            'passing_score' => $this->faker->randomDigit(),
            'max_attempts' => $this->faker->numberBetween(1, 10),
            'is_active' => $this->faker->boolean()
        ];
    }
}
