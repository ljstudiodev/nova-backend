<?php

namespace App\DTO\Repository\Exam;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class ExamRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public ?string $description,
        public int|array|null $created_by,
        public int|array|null $node_id,
        public int|array|null $course_id,
        public int|array|null $duration_minutes,
        public int|array|null $passing_score,
        public ?int $max_attempts,
        public ?bool $is_active,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
            created_by: $data['created_by'] ?? null,
            node_id: $data['node_id'] ?? null,
            course_id: $data['course_id'] ?? null,
            duration_minutes: $data['duration_minutes'] ?? null,
            passing_score: $data['passing_score'] ?? null,
            max_attempts: $data['max_attempts'] ?? null,
            is_active: $data['is_active'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'description' => $this->description,
            'created_by' => $this->created_by,
            'node_id' => $this->node_id,
            'course_id' => $this->course_id,
            'duration_minutes' => $this->duration_minutes,
            'passing_score' => $this->passing_score,
            'max_attempts' => $this->max_attempts,
            'is_active' => $this->is_active,
        ];
    }
}
