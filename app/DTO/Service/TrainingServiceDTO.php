<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class TrainingServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public string|array|null $training_type,
        public int|array|null $entity_id,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data["name"] ?? null,
            training_type: $data["training_type"] ?? null,
            entity_id: $data["entity_id"] ?? null,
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
            "name" => $this->name,
            "training_type" => $this->training_type,
            "entity_id" => $this->entity_id,
            "perPage" => $this->perPage,
            "orderColumn" => $this->orderColumn,
            "orderDirection" => $this->orderDirection,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
