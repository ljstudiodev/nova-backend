<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Node>
 */
class PreferenceFactory extends Factory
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
            'entity_id' => Entity::factory(),
            'training_type' => null,
            'extras' => $this->faker->sentence(3)
        ];
    }
}
