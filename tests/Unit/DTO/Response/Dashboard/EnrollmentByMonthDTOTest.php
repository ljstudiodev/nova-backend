<?php

namespace DTO\Response\Dashboard;

use App\DTO\Response\Dashboard\EnrollmentByMonthDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EnrollmentByMonthDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_query_with_all_fields()
    {
        $data = (object)[
            'year' => 2024,
            'month' => 1,
            'total' => 150
        ];

        $dto = EnrollmentByMonthDTO::fromQuery($data);

        $this->assertEquals('2024-01', $dto->month);
        $this->assertEquals($data->total, $dto->total);
    }
}
