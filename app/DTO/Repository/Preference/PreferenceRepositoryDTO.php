<?php

namespace App\DTO\Repository\Preference;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class PreferenceRepositoryDTO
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
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'user_id' => $this->user_id,
            'entity_id' => $this->entity_id,
            'training_type' => $this->training_type,
            'extras' => $this->extras,
        ];
    }
}
