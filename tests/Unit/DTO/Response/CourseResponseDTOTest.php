<?php

namespace DTO\Response;

use App\DTO\Response\MostAcquiredCoursesResponseDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_query_with_all_fields()
    {
        $data = (object)[
            'id' => 1,
            'name' => 'Course Test',
            'courses_acquired' => 3
        ];

        $dto = MostAcquiredCoursesResponseDTO::fromQuery($data);

        $this->assertEquals($data->id, $dto->id);
        $this->assertEquals($data->name, $dto->name);
        $this->assertEquals($data->courses_acquired, $dto->courses_acquired);
    }
}
