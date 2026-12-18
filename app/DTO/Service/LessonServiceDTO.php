<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class LessonServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public ?array $attachments,
        public int|array|null $node_id,
        public int|array|null $tenant_id,
        public int|array|null $customer_id,
        public ?int $order,
        public ?bool $remove_thumbnail,
        public ?bool $remove_video,
        public ?array $attachment_to_delete_ids,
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
            name: $data['name'] ?? null,
            attachments: $data['attachments'] ?? null,
            node_id: $data['node_id'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            order: $data['order'] ?? null,
            remove_thumbnail: $data['remove_thumbnail'] ?? null,
            remove_video: $data['remove_video'] ?? null,
            attachment_to_delete_ids: $data['attachment_to_delete_ids'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            content_visibility: $data['content_visibility'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'attachments' => $this->attachments,
            'node_id' => $this->node_id,
            'tenant_id' => $this->tenant_id,
            'customer_id' => $this->customer_id,
            'content_visibility' => $this->content_visibility,
            'order' => $this->order,
            'remove_thumbnail' => $this->remove_thumbnail,
            'remove_video' => $this->remove_video,
            'attachment_to_delete_ids' => $this->attachment_to_delete_ids,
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
