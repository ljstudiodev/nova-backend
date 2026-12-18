<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscriber_id' => User::factory()->withRole(RoleNames::STUDENT->value),
            'publisher_id' => User::factory()->withRole(RoleNames::TRAINER->value),
            'reason' => $this->faker->randomElement(SubscriptionReasons::toArray()),
        ];
    }
}
