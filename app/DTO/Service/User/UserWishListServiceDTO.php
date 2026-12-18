<?php

namespace App\DTO\Service\User;

use App\Enums\OrderDirection;

readonly class UserWishListServiceDTO
{
    public function __construct(
        public ?int $user_id,
        public int|array|null $course_id,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data["user_id"] ?? null,
            course_id: $data["course_id"] ?? null,
            perPage: $data["perPage"] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: $data["orderDirection"] ?? null
        );
    }

    public function toArray(): array{
        return [
            "user_id" => $this->user_id,
            "course_id" => $this->course_id,
            "perPage" => $this->perPage,
            "orderColumn" => $this->orderColumn,
            "orderDirection" => $this->orderDirection
        ];
    }
}
