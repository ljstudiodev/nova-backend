<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class NodeRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public int|array|null $course_id,
        public int|array|null $tenant_id,
        public int|array|null $customer_id,
        public ?int $order,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public ?string $content_visibility = null,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data["name"] ?? null,
            course_id: $data["course_id"] ?? null,
            tenant_id: $data["tenant_id"] ?? null,
            customer_id: $data["customer_id"] ?? null,
            order: $data["order"] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: $data["orderDirection"] ?? null,
            created_at: $data["created_at"] ?? null,
            updated_at: $data["updated_at"] ?? null,
            content_visibility: $data['content_visibility'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            "name" => $this->name,
            "course_id" => $this->course_id,
            "order" => $this->order,
        ];
    }
}
