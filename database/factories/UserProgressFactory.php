<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserProgressFactory extends Factory
{
    protected $model = UserProgress::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->withRole(RoleNames::STUDENT->value)->create(),
            'lesson_id' => Lesson::factory()->create(),
            'progress_time' => $this->faker->time(),
            'is_completed' => $this->faker->boolean(),
            'completed_at' => $this->faker->dateTime(),
            'created_at' => $this->faker->dateTime(),
            'updated_at' => $this->faker->dateTime(),
        ];
    }
}
