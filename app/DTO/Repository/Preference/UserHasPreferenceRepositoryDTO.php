<?php

namespace App\DTO\Repository\Preference;

readonly class UserHasPreferenceRepositoryDTO
{
    public function __construct(
        public int $user_id
    ){}

    public static function fromInt(int $userId): self{
        return new self(
            user_id: $userId
        );
    }

    public function toArray(): array{
        return [
            'user_id' => $this->user_id,
        ];
    }
}
