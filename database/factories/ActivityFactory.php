<?php

namespace Database\Factories;

use App\Enums\ActivityTypes;
use App\Enums\DeviceTypes;
use App\Models\ExamAttempt;
use App\Models\UserProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'activity_type' => $this->faker->randomElement(ActivityTypes::toArray()),
            'exam_attempt_id' => ExamAttempt::factory(),
            'user_progress_id' => UserProgress::factory(),
            'ip_address' => $this->faker->ipv4(),
            'browser' => $this->faker->randomElement(['Chrome', 'Firefox', 'Safari', 'Edge']),
            'os' => $this->faker->randomElement(['Windows', 'macOS', 'Linux', 'Android', 'iOS']),
            'device_type' => $this->faker->randomElement(DeviceTypes::toArray()),
            'device' => $this->faker->word(),
            'robot' => null,
        ];
    }
}
