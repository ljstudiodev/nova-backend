<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class TrainingRepositoryDTO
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

    public static function fromArray(array $data) :self{
        return new self(
            name: $data['name'] ?? null,
            training_type: $data['training_type'] ?? null,
            entity_id: $data['entity_id'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray() :array {
        return [
            'name' => $this->name,
            'training_type' => $this->training_type,
            'entity_id' => $this->entity_id,
        ];
    }
}
