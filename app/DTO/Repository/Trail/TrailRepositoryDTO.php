<?php

namespace App\DTO\Repository\Trail;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class TrailRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public int|array|null $created_by,
        public string|array|null $completed_at,
        public ?bool $is_public,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            created_by: $data['created_by'] ?? null,
            completed_at: $data['completed_at'] ?? null,
            is_public: $data['is_public'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(){
        return [
            'name' => $this->name,
            'created_by' => $this->created_by,
            'completed_at' => $this->completed_at,
            'is_public' => $this->is_public,
        ];
    }
}
