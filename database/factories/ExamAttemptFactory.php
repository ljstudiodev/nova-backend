<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Node>
 */
class ExamAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $exam = Exam::factory()->create();

        return [
            'user_id' => User::factory()->withRole(RoleNames::STUDENT->value)->create(),
            'exam_id' => $exam->id,
            'attempt_number' => $this->faker->numberBetween(1, $exam->max_attempts),
            'score' => $this->faker->randomDigit(),
            'answers' => json_encode([
                1 => $this->faker->word(),
                2 => $this->faker->word(),
                3 => $this->faker->randomDigit(),
                4 => $this->faker->randomDigit(),
                5 => $this->faker->randomDigit(),
            ]),
            'passed' => $this->faker->boolean(),
            'started_at' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
            'completed_at' => $this->faker->dateTime()->format('Y-m-d H:i:s'),
        ];
    }
}
