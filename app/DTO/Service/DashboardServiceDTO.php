<?php

namespace App\DTO\Service;

readonly class DashboardServiceDTO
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

    public function toArray(): array
    {
        return [
            "tenant_id" => $this->tenant_id,
            "customer_id" => $this->customer_id,
            "course_id" => $this->course_id,
            "time_range" => $this->time_range,
            "perPage" => $this->perPage,
            "granularity" => $this->granularity,
        ];
    }
}
