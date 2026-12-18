<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class TrailServiceDTO
{
    use TracksSentFieldsTrait;

    /**
     * Create a new class instance.
     */
    public function __construct(
        public ?string $name,
        public int|array|null $created_by,
        public ?array $courses,
        public ?array $completed_at,
        public ?bool $is_public,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data){
        return new self(
            name: $data['name'] ?? null,
            created_by: $data['created_by'] ?? null,
            courses: $data['courses'] ?? null,
            completed_at: $data['completed_at'] ?? null,
            is_public: $data['is_public'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(){
        return [
            'name' => $this->name,
            'created_by' => $this->created_by,
            'courses' => $this->courses,
            'completed_at' => $this->completed_at,
            'is_public' => $this->is_public,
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
