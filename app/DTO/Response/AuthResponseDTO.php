<?php

namespace App\DTO\Response;

readonly class AuthResponseDTO
{
    public function __construct(
        public ?string $token,
        public ?bool $hasPreferences = null,
        public ?int $userId = null,
    ){}

    public static function fromString(?string $token): self
    {
        return new self(
            token: $token,
        );
    }

    public static function fromLogin(string $token, bool $hasPreferences, int $userId): self
    {
        return new self(
            token: $token,
            hasPreferences: $hasPreferences,
            userId: $userId,
        );
    }
}
