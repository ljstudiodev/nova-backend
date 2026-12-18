<?php

namespace Database\Factories;

use App\Enums\QuestionTypes;
use App\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Node>
 */
class ExamQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory()->create()->id,
            'question' => $this->faker->sentence(3),
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
            'options' => [
                1 => $this->faker->word(),
                2 => $this->faker->word(),
                3 => $this->faker->word(),
                4 => $this->faker->word(),
                5 => $this->faker->word(),
            ],
            'correct_answer' => $this->faker->numberBetween(1, 10),
            'score' => $this->faker->randomDigit(),
        ];
    }
}
