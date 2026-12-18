<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class NewsletterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'is_active' => false,
            'title' => $this->faker->sentence(3),
            'content' => $this->faker->sentence(3),
            'media_path' => '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/newsletters/1/media_' . $this->faker->uuid . '.png',
        ];
    }
}
