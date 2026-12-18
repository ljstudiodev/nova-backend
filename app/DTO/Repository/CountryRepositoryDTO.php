<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;

readonly class CountryRepositoryDTO
{
    public function __construct(
        public ?string $name,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name
        ];
    }
}
