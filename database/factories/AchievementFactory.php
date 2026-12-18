<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Achievement>
 */
class AchievementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->sentence(3),
            'created_by' => User::factory()->withRole(RoleNames::ADMIN->value),
            'family_key' => null,
            'level' => AchievementLevels::BRONZE->value,
            'icon_key' => AchievementIcons::MEDAL->value,
            'background_color' => AchievementBackgroundColors::RED_700->value,
            'is_active' => true,
            'description' => $this->faker->sentence(),
        ];
    }
}
