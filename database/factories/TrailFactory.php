<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trail>
 */
class TrailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'created_by' => User::factory()->withRole(RoleNames::ADMIN->value)->create(),
            'is_public' => true,
        ];
    }
}
