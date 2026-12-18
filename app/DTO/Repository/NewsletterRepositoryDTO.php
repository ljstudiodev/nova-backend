<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class NewsletterRepositoryDTO
{
    use TracksSentFieldsTrait;

    /**
     * Create a new class instance.
     */
    public function __construct(
        public int|array|null $user_id,
        public ?int $subscriber_id,
        public ?string $role,
        public ?string $title,
        public ?string $content,
        public ?bool $is_active,
        public ?int $tenant_id,
        public ?int $customer_id,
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
            subscriber_id: $data['subscriber_id'] ?? null,
            role: $data['role'] ?? null,
            title: $data['title'] ?? null,
            content: $data['content'] ?? null,
            is_active: $data['is_active'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            customer_id: $data['customer_id'] ?? null,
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
            'title' => $this->title,
            'content' => $this->content,
            'is_active' => $this->is_active,
        ];
    }
}
