<?php

namespace DTO\Repository;

use App\DTO\Repository\Course\CoursesByUserPreferencesRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursesByPreferencesRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->user_id, $array['user_id']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = CoursesByUserPreferencesRepositoryDTO::fromArray([
            'user_id' => 1,
            'perPage' => 'all',
        ]);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
