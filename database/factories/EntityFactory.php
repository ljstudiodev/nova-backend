<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Entity;

class EntityFactory extends Factory
{
    protected $model = Entity::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->company,
            'logo' => '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/entities/1/logo_' . $this->faker->uuid . '.jpg',
            'dominant_color' => $this->faker->hexColor,
            'secondary_color' => $this->faker->hexColor,
        ];
    }
}