<?php

namespace App\DTO\Response\User;

readonly class UserAchievementProgressResponseDTO
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public int $id,
        public string $family_key,
        public string $name,
        public string $level,
        public string $icon_key,
        public string $background_color,
        public array $rules
    ){}

    public static function fromArray(array $data): self{
        return new self(
            id: $data['id'],
            family_key: $data['family_key'],
            name: $data['name'],
            level: $data['level'],
            icon_key: $data['icon_key'],
            background_color: $data['background_color'],
            rules: $data['rules']
        );
    }
}
