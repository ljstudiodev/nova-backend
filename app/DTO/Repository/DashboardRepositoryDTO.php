<?php

namespace App\DTO\Repository;

readonly class DashboardRepositoryDTO
{
    public function __construct(
        public int|array|null $tenant_id,
        public int|array|null $customer_id,
        public int|array|null $course_id,
        public ?string $time_range,
        public int|string|null $perPage,
        public ?string $granularity = null,
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            tenant_id: $data["tenant_id"] ?? null,
            customer_id: $data["customer_id"] ?? null,
            course_id: $data["course_id"] ?? null,
            time_range: $data["time_range"] ?? null,
            perPage: $data["perPage"] ?? null,
            granularity: $data["granularity"] ?? null,
        );
    }
}
