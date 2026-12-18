<?php

namespace DTO\Response\Dashboard;

use App\DTO\Response\Dashboard\MostCompletedCourseDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MostCompletedCourseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_query_with_all_fields()
    {
        $data = (object)[
            'id' => 1,
            'name' => 'Course Test',
            'completions' => 50
        ];

        $dto = MostCompletedCourseDTO::fromQuery($data);

        $this->assertEquals($data->id, $dto->id);
        $this->assertEquals($data->name, $dto->name);
        $this->assertEquals($data->completions, $dto->completions);
    }
}
