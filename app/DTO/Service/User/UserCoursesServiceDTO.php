<?php

namespace App\DTO\Service\User;

use App\Enums\OrderDirection;
use Carbon\Carbon;

readonly class UserCoursesServiceDTO
{
    public function __construct(
        public int|array|null $course_id,
        public ?int $vendor_id,
        public ?array $completed_at,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            course_id: $data['course_id'] ?? null,
            vendor_id: $data['vendor_id'] ?? null,
            completed_at: $data['completed_at'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null
        );
    }

    public function toArray(): array
    {
        return [
            'course_id' => $this->course_id,
            'vendor_id' => $this->vendor_id,
            'completed_at' => $this->completed_at,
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
