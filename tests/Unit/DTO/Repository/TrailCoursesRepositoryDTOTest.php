<?php

namespace DTO\Repository;

use App\DTO\Repository\Trail\TrailCoursesRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailCoursesRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            [
                'course_id' => 15,
                'order' => 1
            ],
            [
                'course_id' => 6,
                'order' => 2
            ]
        ];

        $dto = TrailCoursesRepositoryDTO::fromArray($data);

        $this->assertEquals(15, $dto->courses[0]['course_id']);
        $this->assertEquals(1, $dto->courses[0]['order']);
        $this->assertEquals(6, $dto->courses[1]['course_id']);
        $this->assertEquals(2, $dto->courses[1]['order']);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $courses_id = [15,6];
        $orders = [1,2];
        $data = [
            [
                'course_id' => $courses_id[0],
                'order' => $orders[0],
            ],
            [
                'course_id' => $courses_id[1],
                'order' => $orders[1],
            ]
        ];

        $dto = TrailCoursesRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $i = 0;
        foreach ($array as $course_id => $order) {
            $this->assertEquals($courses_id[$i], $course_id);
            $this->assertEquals($orders[$i], $order['order']);
            $i++;
        }
    }
}
