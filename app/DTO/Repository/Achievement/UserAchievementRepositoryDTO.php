<?php

namespace App\DTO\Repository\Achievement;

readonly class UserAchievementRepositoryDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public int $user_id,
        public int $achievement_id,
        public ?string $seen_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data["user_id"],
            achievement_id: $data["achievement_id"],
            seen_at: $data['seen_at'] ?? null
        );
    }
}
