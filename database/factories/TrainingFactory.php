<?php

namespace Database\Factories;

use App\Enums\TrainingTypes;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Training;
use App\Models\Entity;

class TrainingFactory extends Factory
{
    protected $model = Training::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(3),
            'training_type' => $this->faker->randomElement(TrainingTypes::toArray()),
            'entity_id' => Entity::factory(),
        ];
    }
}
