<?php

namespace App\DTO\Response\Dashboard;

readonly class EnrollmentByMonthDTO
{
    public function __construct(
        public string $month,
        public int $total,
    ) {}

    public static function fromQuery(object $data): self
    {
        return new self(
            month: $data->period ?? sprintf('%04d-%02d', $data->year, $data->month),
            total: $data->total,
        );
    }
}
