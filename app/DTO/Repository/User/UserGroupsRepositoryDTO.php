<?php

namespace App\DTO\Repository\User;

readonly class UserGroupsRepositoryDTO
{
    public function __construct(
        public array|int|null $groups
    ){}

    public static function fromArray(array|int|null $data): self {
        return new self(
            groups: $data ?? null
        );
    }

    public function toArray(): array|int|null{
        return $this->groups;
    }
}
