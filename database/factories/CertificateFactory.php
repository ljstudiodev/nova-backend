<?php

namespace Database\Factories;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Certificate>
 */
class CertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'certificate_hash' => Str::orderedUuid()->toString(),
            'user_id' => User::factory()->withRole(RoleNames::STUDENT->value),
            'course_id' => Course::factory(),
            'due_date' => null,
        ];
    }

    /**
     * Certificate that expires at the given moment.
     */
    public function dueAt(\DateTimeInterface|string|null $dueDate): static
    {
        return $this->state(fn (array $attributes) => [
            'due_date' => $dueDate,
        ]);
    }

    /**
     * Legacy certificate (soft deleted).
     */
    public function legacy(): static
    {
        return $this->state(fn (array $attributes) => [
            'deleted_at' => now(),
        ]);
    }
}
