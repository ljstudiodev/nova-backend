<?php

namespace DTO\Service;

use App\DTO\Service\Course\CourseServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\TimeRange;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Course Test',
            'training_id' => 1,
            'course_dependency_id' => 1,
            'price' => 15099,
            'created_by' => 1,
            'time_range' => TimeRange::MONTHLY->value,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = CourseServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['training_id'], $dto->training_id);
        $this->assertEquals($data['course_dependency_id'], $dto->course_dependency_id);
        $this->assertEquals($data['created_by'], $dto->created_by);
        $this->assertEquals($data['price'], $dto->price);
        $this->assertEquals(TimeRange::MONTHLY, $dto->time_range);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_creates_dto_from_array_with_only_required_fields(){
        $data = [
            'name' => 'Course Test',
            'training_id' => 1,
            'price' => 15099,
            'created_by' => 1,
        ];

        $dto = CourseServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['training_id'], $dto->training_id);
        $this->assertNull( $dto->course_dependency_id);
        $this->assertEquals($data['created_by'], $dto->created_by);
        $this->assertEquals($data['price'], $dto->price);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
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
            'time_range' => TimeRange::DAILY->value,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => 'ASC',
        ];
        $dto = CourseServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->training_id, $array['training_id']);
        $this->assertEquals($dto->course_dependency_id, $array['course_dependency_id']);
        $this->assertEquals($dto->created_by, $array['created_by']);
        $this->assertEquals($dto->price, $array['price']);
        $this->assertEquals($dto->time_range, $array['time_range']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
    }

    #[Test]
    public function it_sets_time_range_as_null_when_not_provided()
    {
        $dto = CourseServiceDTO::fromArray(['name' => 'Course Test']);

        $this->assertNull($dto->time_range);
        $this->assertArrayHasKey('time_range', $dto->toArray());
        $this->assertNull($dto->toArray()['time_range']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Course Test',
            'training_id' => 1,
            'course_dependency_id' => 1,
            'created_by' => 1,
            'price' => 15099,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => 'ASC',
        ];

        $dto = CourseServiceDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsInt($dto->training_id);
        $this->assertIsInt($dto->course_dependency_id);
        $this->assertIsInt($dto->created_by);
        $this->assertIsInt($dto->price);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = CourseServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
