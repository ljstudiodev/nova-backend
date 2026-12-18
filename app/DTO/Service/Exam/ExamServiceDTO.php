<?php

namespace App\DTO\Service\Exam;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class ExamServiceDTO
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
            duration_minutes: $data['duration_minutes'] ?? [],
            passing_score: $data['passing_score'] ?? [],
            max_attempts: $data['max_attempts'] ?? null,
            is_active: $data['is_active'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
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
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
