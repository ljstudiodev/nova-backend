<?php

namespace App\DTO\Service\User;

use App\Enums\AchievementMetrics;

readonly class UserAchievementServiceDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public int $user_id,
        public AchievementMetrics $metric,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data["user_id"],
            metric: $data["metric"],
        );
    }

    public function toArray(): array{
        return [
            "user_id" => $this->user_id,
            "metric" => $this->metric,
        ];
    }
}
