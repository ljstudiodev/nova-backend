<?php

namespace App\DTO\Repository\Achievement;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class AchievementRepositoryDTO
{
    use TracksSentFieldsTrait;

    /**
     * Create a new class instance.
     */
    public function __construct(
        public ?string $name,
        public int|array|null $created_by,
        public ?string $family_key,
        public string|array|null $level,
        public string|array|null $icon_key,
        public string|array|null $background_color,
        public ?bool $is_active,
        public ?string $description,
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
            family_key: $data['family_key'] ?? null,
            level: $data['level'] ?? null,
            icon_key: $data['icon_key'] ?? null,
            background_color: $data['background_color'] ?? null,
            is_active: $data['is_active'] ?? null,
            description: $data['description'] ?? null,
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
            "name" => $this->name,
            "created_by" => $this->created_by,
            "family_key" => $this->family_key,
            "level" => $this->level,
            "icon_key" => $this->icon_key,
            "background_color" => $this->background_color,
            "is_active" => $this->is_active,
            "description" => $this->description,
        ];
    }
}
