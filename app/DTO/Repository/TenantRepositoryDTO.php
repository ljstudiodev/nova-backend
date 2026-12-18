<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class TenantRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?int $id,
        public ?int $user_id,
        public ?string $name,
        public ?string $domain,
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
            id: $data['id'] ?? null,
            user_id: $data['user_id'] ?? null,
            name: $data['name'] ?? null,
            domain: $data['domain'] ?? null,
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

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'domain' => $this->domain,
            'dominant_color' => $this->dominant_color,
            'secondary_color' => $this->secondary_color,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection?->value,
        ];
    }
}
