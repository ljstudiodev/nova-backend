<?php

namespace App\DTO\Service\Achievement;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use Carbon\Carbon;

readonly class AchievementServiceDTO
{
    use TracksSentFieldsTrait;

    /**
     * Create a new class instance.
     */
    public function __construct(
        public ?string $name,
        public int|array|null $created_by,
        public ?int $user_id,
        public ?string $family_key,
        public string|array|null $level,
        public string|array|null $icon_key,
        public string|array|null $background_color,
        public ?bool $is_active,
        public ?string $description,
        public ?string $seen_at,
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
            user_id: $data['user_id'] ?? null,
            family_key: $data['family_key'] ?? null,
            level: $data['level'] ?? null,
            icon_key: $data['icon_key'] ?? null,
            background_color: $data['background_color'] ?? null,
            is_active: $data['is_active'] ?? null,
            description: $data['description'] ?? null,
            seen_at: $data['seen_at'] ?? null,
            perPage: $data["perPage"] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            "name" => $this->name,
            "created_by" => $this->created_by,
            "user_id" => $this->user_id,
            "family_key" => $this->family_key,
            "level" => $this->level,
            "icon_key" => $this->icon_key,
            "background_color" => $this->background_color,
            "is_active" => $this->is_active,
            "description" => $this->description,
            "seen_at" => $this->seen_at,
            "perPage" => $this->perPage,
            "orderColumn" => $this->orderColumn,
            "orderDirection" => $this->orderDirection,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
