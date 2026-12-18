<?php

namespace Database\Factories;

use App\Enums\AchievementMetrics;
use App\Models\Achievement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AchievementCriteria>
 */
class AchievementCriteriaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'achievement_id' => Achievement::factory(),
            'metric' => AchievementMetrics::COURSES_COMPLETED->value,
            'target_value' => $this->faker->numberBetween(1, 20),
            'course_id' => null,
            'trail_id' => null,
            'training_id' => null,
            'exam_id' => null,
        ];
    }
}
