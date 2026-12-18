<?php

namespace App\DTO\Repository\User;

readonly class UserRolesRepositoryDTO
{
    public function __construct(
        public string|array|null $role
    ){}

    public static function fromArray(string|array|null $data): self{
        return new self(
            role: $data ?? null
        );
    }

    public function toArray(): array{
        return [
            'roles' => $this->role
        ];
    }
}
