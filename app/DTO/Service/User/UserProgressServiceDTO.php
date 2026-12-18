<?php

namespace App\DTO\Service\User;


use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Illuminate\Support\Carbon;

readonly class UserProgressServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public int|array|null $user_id,
        public int|array|null $customer_id,
        public int|array|null $tenant_id,
        public int|array|null $course_id,
        public int|array|null $node_id,
        public int|array|null $lesson_id,
        public ?int $progress_time,
        public ?bool $is_completed,
        public bool $only_not_completed_courses,
        public string|array|null $completed_at,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data["user_id"] ?? null,
            customer_id: $data["customer_id"] ?? null,
            tenant_id: $data["tenant_id"] ?? null,
            course_id: $data["course_id"] ?? null,
            node_id: $data["node_id"] ?? null,
            lesson_id: $data["lesson_id"] ?? null,
            progress_time: $data["progress_time"] ?? null,
            is_completed: $data["is_completed"] ?? null,
            only_not_completed_courses: $data["only_not_completed_courses"] ?? false,
            completed_at: $data["completed_at"] ?? null,
            perPage: $data["perPage"] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            "user_id" => $this->user_id,
            "customer_id" => $this->customer_id,
            "tenant_id" => $this->tenant_id,
            "course_id" => $this->course_id,
            "node_id" => $this->node_id,
            "lesson_id" => $this->lesson_id,
            "progress_time" => $this->progress_time,
            "is_completed" => $this->is_completed,
            "only_not_completed_courses" => $this->only_not_completed_courses,
            "completed_at" => $this->completed_at,
            "perPage" => $this->perPage,
            "orderColumn" => $this->orderColumn,
            "orderDirection" => $this->orderDirection,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            \Carbon\Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d")
        ];
    }
}
