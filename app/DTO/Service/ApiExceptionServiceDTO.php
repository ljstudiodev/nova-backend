<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;

readonly class ApiExceptionServiceDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
