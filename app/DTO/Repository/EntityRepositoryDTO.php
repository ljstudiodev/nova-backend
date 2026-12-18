<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class EntityRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public ?string $dominant_color,
        public ?string $secondary_color,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            dominant_color: $data['dominant_color'] ?? null,
            secondary_color: $data['secondary_color'] ?? null,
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
            'dominant_color' => $this->dominant_color,
            'secondary_color' => $this->secondary_color,
        ];
    }
}
