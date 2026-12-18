<?php

namespace DTO\Response\Dashboard;

use App\DTO\Response\Dashboard\UserActivityByMonthDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserActivityByMonthDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_query_with_all_fields()
    {
        $data = (object)[
            'month' => '2024-01',
            'active_users' => 150
        ];

        $dto = UserActivityByMonthDTO::fromQuery($data);

        $this->assertEquals($data->month, $dto->month);
        $this->assertEquals($data->active_users, $dto->active_users);
    }
}
