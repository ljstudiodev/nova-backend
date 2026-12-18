<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\DTO\Repository\User\UserCoursesRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCoursesRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            [
                'completed_at' => '2026-04-15 10:00:00'
            ],
            [
                'completed_at' => null
            ]
        ];

        $dto = UserCoursesRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->courses);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $course_id_1 = 1;
        $course_id_2 = 2;
        $data = [
            [
                'course_id' => $course_id_1,
                'completed_at' => '2026-04-15 10:00:00'
            ],
            [
                'course_id' => $course_id_2,
                'completed_at' => null
            ]
        ];

        $dto = UserCoursesRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->courses);

        $array = $dto->toArray();

        $this->assertIsArray($array);

        $this->assertEquals(array_key_first($array),$course_id_1);
        $this->assertEquals(array_key_last($array),$course_id_2);
        $this->assertArrayHasKey($dto->courses[1]['course_id'], $array);
        $this->assertEquals($array[$course_id_1]['completed_at'], $dto->courses[0]['completed_at']);
        $this->assertEquals($array[$course_id_2]['completed_at'], $dto->courses[1]['completed_at']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [1,2,3];

        $dto = UserCoursesRepositoryDTO::fromArray($data);

        $this->assertIsArray($dto->courses);
    }

    #[Test]
    public function it_converts_filters_dto_to_array_with_all_fields()
    {
        $data = [
            'course_id' => 1,
            'completed_at' => ['2026-04-15', '2026-04-16'],
            'perPage' => 10
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('course_id', $array);
        $this->assertArrayHasKey('completed_at', $array);
        $this->assertEquals(1, $array['course_id']);
    }

    #[Test]
    public function it_excludes_per_page_from_to_array()
    {
        $data = [
            'course_id' => 5,
            'completed_at' => null,
            'perPage' => 20
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayNotHasKey('perPage', $array);
    }

    #[Test]
    public function it_includes_null_course_id_in_to_array()
    {
        $data = [
            'course_id' => null,
            'completed_at' => ['2026-04-15', '2026-04-16'],
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayHasKey('course_id', $array);
        $this->assertNull($array['course_id']);
    }

    #[Test]
    public function it_includes_null_completed_at_in_to_array()
    {
        $data = [
            'course_id' => 3,
            'completed_at' => null,
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertNull($array['completed_at']);
    }

    #[Test]
    public function it_returns_correct_keys_in_to_array()
    {
        $data = [
            'course_id' => 1,
            'vendor_id' => 2,
            'completed_at' => ['2026-04-15', '2026-04-16'],
            'perPage' => 50
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertCount(3, $array);
        $this->assertEquals(['course_id', 'vendor_id', 'completed_at'], array_keys($array));
    }

    #[Test]
    public function it_includes_vendor_id_in_filters_dto_to_array()
    {
        $data = [
            'course_id' => 1,
            'vendor_id' => 5,
            'completed_at' => ['2026-04-15', '2026-04-16'],
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayHasKey('vendor_id', $array);
        $this->assertEquals(5, $array['vendor_id']);
    }

    #[Test]
    public function it_includes_null_vendor_id_in_filters_dto_to_array()
    {
        $data = [
            'course_id' => 1,
            'vendor_id' => null,
            'completed_at' => null,
        ];

        $dto = UserCoursesFiltersRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayHasKey('vendor_id', $array);
        $this->assertNull($array['vendor_id']);
    }

    #[Test]
    public function it_converts_dto_to_array_with_vendor_id()
    {
        $course_id_1 = 1;
        $vendor_id = 10;
        $data = [
            [
                'course_id'    => $course_id_1,
                'completed_at' => '2026-04-15 10:00:00',
                'vendor_id'    => $vendor_id,
            ]
        ];

        $dto = UserCoursesRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayHasKey($course_id_1, $array);
        $this->assertEquals($vendor_id, $array[$course_id_1]['vendor_id']);
    }

    #[Test]
    public function it_converts_dto_to_array_with_null_vendor_id()
    {
        $course_id_1 = 3;
        $data = [
            [
                'course_id'    => $course_id_1,
                'completed_at' => null,
            ]
        ];

        $dto = UserCoursesRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayHasKey($course_id_1, $array);
        $this->assertNull($array[$course_id_1]['vendor_id']);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all_in_filters_dto()
    {
        $dto = UserCoursesFiltersRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
