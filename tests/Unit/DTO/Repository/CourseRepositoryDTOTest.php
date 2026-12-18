<?php

namespace DTO\Repository;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TimeRange;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Course Test',
            'training_id' => 1,
            'course_dependency_id' => 1,
            'created_by' => 1,
            'price' => 150,
            'time_range' => TimeRange::MONTHLY,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = CourseRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['training_id'], $dto->training_id);
        $this->assertEquals($data['course_dependency_id'], $dto->course_dependency_id);
        $this->assertEquals($data['created_by'], $dto->created_by);
        $this->assertEquals($data['price'], $dto->price);
        $this->assertEquals(TimeRange::MONTHLY, $dto->time_range);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_sets_time_range_as_null_when_not_provided()
    {
        $dto = CourseRepositoryDTO::fromArray(['name' => 'Course Test']);

        $this->assertNull($dto->time_range);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'Course Test',
            'training_id' => 1,
            'course_dependency_id' => 1,
            'created_by' => 1,
            'price' => 150.99,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = CourseRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->training_id, $array['training_id']);
        $this->assertEquals($dto->course_dependency_id, $array['course_dependency_id']);
        $this->assertEquals($dto->created_by, $array['created_by']);
        $this->assertEquals($dto->price, $array['price']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Course Test',
            'training_id' => 1,
            'course_dependency_id' => 1,
            'created_by' => 1,
            'price' => 150,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = CourseRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsInt($dto->training_id);
        $this->assertIsInt($dto->course_dependency_id);
        $this->assertIsInt($dto->created_by);
        $this->assertIsInt($dto->price);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

}
