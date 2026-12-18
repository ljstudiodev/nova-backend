<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class NewsletterServiceDTO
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
        public ?bool $remove_media,
        public ?bool $is_active,
        public ?int $tenant_id,
        public ?int $customer_id,
        public ?string $content,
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
            remove_media: $data['remove_media'] ?? null,
            is_active: $data['is_active'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            content: $data['content'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'user_id' => $this->user_id,
            'subscriber_id' => $this->subscriber_id,
            'role' => $this->role,
            'title' => $this->title,
            'remove_media' => $this->remove_media,
            'is_active' => $this->is_active,
            'tenant_id' => $this->tenant_id,
            'customer_id' => $this->customer_id,
            'content' => $this->content,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
