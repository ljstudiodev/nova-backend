<?php

namespace App\DTO\Service\Preference;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class PreferenceServiceDTO
{
    use TracksSentFieldsTrait;

    /**
     * Create a new class instance.
     */
    public function __construct(
        public int|array|null $user_id,
        public int|array|null $entity_id,
        public string|array|null $training_type,
        public ?string $extras,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'] ?? null,
            entity_id: $data['entity_id'] ?? null,
            training_type: $data["training_type"] ?? null,
            extras: $data['extras'] ?? null,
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
            'user_id' => $this->user_id,
            'entity_id' => $this->entity_id,
            'training_type' => $this->training_type,
            'extras' => $this->extras,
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
