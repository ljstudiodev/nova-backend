<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserCourseCompletedRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCourseCompletedRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_extracts_course_ids_from_array_of_rows()
    {
        $data = [
            ['course_id' => 5],
            ['course_id' => 8],
        ];

        $dto = UserCourseCompletedRepositoryDTO::fromArray($data);

        $this->assertEquals([5, 8], $dto->courseIds);
    }

    #[Test]
    public function it_returns_empty_array_when_no_rows_are_given()
    {
        $dto = UserCourseCompletedRepositoryDTO::fromArray([]);

        $this->assertEquals([], $dto->courseIds);
    }

    #[Test]
    public function it_ignores_rows_without_a_course_id_key()
    {
        $data = [
            ['course_id' => 5],
            [],
        ];

        $dto = UserCourseCompletedRepositoryDTO::fromArray($data);

        $this->assertEquals([5], $dto->courseIds);
    }
}
