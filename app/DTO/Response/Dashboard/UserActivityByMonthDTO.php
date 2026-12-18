<?php

namespace App\DTO\Response\Dashboard;

readonly class UserActivityByMonthDTO
{
    public function __construct(
        public string $month,
        public int $active_users,
    ) {}

    public static function fromQuery(object $data): self
    {
        return new self(
            month: $data->month,
            active_users: $data->active_users,
        );
    }
}
