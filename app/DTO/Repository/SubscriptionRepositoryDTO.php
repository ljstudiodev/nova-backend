<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class SubscriptionRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public array|int|null $subscriber_id,
        public array|int|null $publisher_id,
        public array|string|null $reason,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            subscriber_id: $data["subscriber_id"] ?? null,
            publisher_id: $data["publisher_id"] ?? null,
            reason: $data["reason"] ?? null,
            perPage: $data["perPage"] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data["created_at"] ?? null,
            updated_at: $data["updated_at"] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            "subscriber_id" => $this->subscriber_id,
            "publisher_id" => $this->publisher_id,
            "reason" => $this->reason,
        ];
    }
}
