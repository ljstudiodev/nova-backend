<?php

namespace App\DTO\Repository\Achievement;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class AchievementCriteriaRepositoryDTO
{
    use TracksSentFieldsTrait;
    /**
     * Create a new class instance.
     */
    public function __construct(
        public int|array|null $achievement_id,
        public string|array|null $metric,
        public int|array|null $course_id,
        public int|array|null $trail_id,
        public int|array|null $training_id,
        public int|array|null $exam_id,
        public ?int $target_value,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            achievement_id: $data['achievement_id'] ?? null,
            metric: $data['metric'] ?? null,
            course_id: $data['course_id'] ?? null,
            trail_id: $data['trail_id'] ?? null,
            training_id: $data['training_id'] ?? null,
            exam_id: $data['exam_id'] ?? null,
            target_value: $data['target_value'] ?? null,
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
            'achievement_id' => $this->achievement_id,
            'metric' => $this->metric,
            'course_id' => $this->course_id,
            'trail_id' => $this->trail_id,
            'training_id' => $this->training_id,
            'exam_id' => $this->exam_id,
            'target_value' => $this->target_value
        ];
    }
}
