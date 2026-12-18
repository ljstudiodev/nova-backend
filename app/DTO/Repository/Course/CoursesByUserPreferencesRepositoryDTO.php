<?php

namespace App\DTO\Repository\Course;

use App\Enums\OrderDirection;
use Illuminate\Support\Collection;

readonly class CoursesByUserPreferencesRepositoryDTO
{
    public function __construct(
        public int $user_id,
        public Collection $preferences,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public array|null $created_at,
        public array|null $updated_at
    ){}

    public function toArray(): array{
        return [
            'user_id'        => $this->user_id,
            'preferences'    => $this->preferences,
            'perPage'        => $this->perPage,
            'orderColumn'    => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at'     => $this->created_at,
            'updated_at'     => $this->updated_at,
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'],
            preferences: $data['preferences'] ?? collect(),
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null
        );
    }
}
