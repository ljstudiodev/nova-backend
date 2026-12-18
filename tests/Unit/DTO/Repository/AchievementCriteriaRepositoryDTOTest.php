<?php

namespace DTO\Repository;

use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_empty_array_with_null_fields()
    {
        $dto = AchievementCriteriaRepositoryDTO::fromArray([]);

        $this->assertInstanceOf(AchievementCriteriaRepositoryDTO::class, $dto);
        $this->assertNull($dto->achievement_id);
        $this->assertNull($dto->metric);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->trail_id);
        $this->assertNull($dto->training_id);
        $this->assertNull($dto->exam_id);
        $this->assertNull($dto->target_value);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_creates_dto_from_array_with_scalar_fields()
    {
        $dto = AchievementCriteriaRepositoryDTO::fromArray([
            'achievement_id' => 1,
            'metric' => 'courses_completed',
            'course_id' => 2,
            'trail_id' => 3,
            'training_id' => 4,
            'exam_id' => 5,
            'target_value' => 10,
            'perPage' => 15,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ]);

        $this->assertEquals(1, $dto->achievement_id);
        $this->assertEquals('courses_completed', $dto->metric);
        $this->assertEquals(2, $dto->course_id);
        $this->assertEquals(3, $dto->trail_id);
        $this->assertEquals(4, $dto->training_id);
        $this->assertEquals(5, $dto->exam_id);
        $this->assertEquals(10, $dto->target_value);
        $this->assertEquals(15, $dto->perPage);
        $this->assertEquals('id', $dto->orderColumn);
        $this->assertEquals(OrderDirection::ASC, $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_with_array_shaped_filters()
    {
        $dto = AchievementCriteriaRepositoryDTO::fromArray([
            'achievement_id' => [1, 2],
            'metric' => ['courses_completed', 'exams_passed'],
            'course_id' => [3, 4],
            'trail_id' => [5, 6],
            'training_id' => [7, 8],
            'exam_id' => [9, 10],
        ]);

        $this->assertEquals([1, 2], $dto->achievement_id);
        $this->assertEquals(['courses_completed', 'exams_passed'], $dto->metric);
        $this->assertEquals([3, 4], $dto->course_id);
        $this->assertEquals([5, 6], $dto->trail_id);
        $this->assertEquals([7, 8], $dto->training_id);
        $this->assertEquals([9, 10], $dto->exam_id);
    }

    #[Test]
    public function it_converts_dto_to_array_with_only_db_columns()
    {
        $dto = AchievementCriteriaRepositoryDTO::fromArray([
            'achievement_id' => 1,
            'metric' => 'courses_completed',
            'course_id' => 2,
            'target_value' => 10,
            'perPage' => 15,
            'orderColumn' => 'id',
        ]);

        $array = $dto->toArray();

        $this->assertEquals([
            'achievement_id' => 1,
            'metric' => 'courses_completed',
            'course_id' => 2,
            'trail_id' => null,
            'training_id' => null,
            'exam_id' => null,
            'target_value' => 10,
        ], $array);
        $this->assertArrayNotHasKey('perPage', $array);
        $this->assertArrayNotHasKey('orderColumn', $array);
    }
}
