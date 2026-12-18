<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class TenantServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public ?string $domain,
        public ?bool $remove_logo,
        public ?bool $remove_icon,
        public ?bool $remove_video_intro,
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
            domain: $data['domain'] ?? null,
            remove_logo: $data['remove_logo'] ?? null,
            remove_icon: $data['remove_icon'] ?? null,
            remove_video_intro: $data['remove_video_intro'] ?? null,
            dominant_color: $data['dominant_color'] ?? null,
            secondary_color: $data['secondary_color'] ?? null,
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
            'name' => $this->name,
            'domain' => $this->domain,
            'remove_logo' => $this->remove_logo,
            'remove_icon' => $this->remove_icon,
            'remove_video_intro' => $this->remove_video_intro,
            'dominant_color' => $this->dominant_color,
            'secondary_color' => $this->secondary_color,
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
