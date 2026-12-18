<?php

namespace DTO\Service;

use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_empty_array_with_null_fields()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([]);

        $this->assertInstanceOf(AchievementCriteriaServiceDTO::class, $dto);
        $this->assertNull($dto->achievement_id);
        $this->assertNull($dto->metric);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->trail_id);
        $this->assertNull($dto->training_id);
        $this->assertNull($dto->exam_id);
        $this->assertNull($dto->target_value);
    }

    #[Test]
    public function it_creates_dto_from_array_with_scalar_fields()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => 1,
            'metric' => 'courses_completed',
            'course_id' => 2,
            'target_value' => 10,
            'perPage' => 15,
            'orderColumn' => 'id',
            'orderDirection' => 'ASC',
        ]);

        $this->assertEquals(1, $dto->achievement_id);
        $this->assertEquals('courses_completed', $dto->metric);
        $this->assertEquals(2, $dto->course_id);
        $this->assertEquals(10, $dto->target_value);
        $this->assertEquals(15, $dto->perPage);
        $this->assertEquals('id', $dto->orderColumn);
        $this->assertEquals(OrderDirection::ASC, $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_with_array_shaped_filters()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => [1, 2],
            'metric' => ['courses_completed', 'exams_passed'],
            'trail_id' => [3, 4],
            'training_id' => [5, 6],
            'exam_id' => [7, 8],
        ]);

        $this->assertEquals([1, 2], $dto->achievement_id);
        $this->assertEquals(['courses_completed', 'exams_passed'], $dto->metric);
        $this->assertEquals([3, 4], $dto->trail_id);
        $this->assertEquals([5, 6], $dto->training_id);
        $this->assertEquals([7, 8], $dto->exam_id);
    }

    #[Test]
    public function it_returns_null_order_direction_for_invalid_value()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['orderDirection' => 'sideways']);

        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_normalizes_created_at_range_to_start_and_end_of_day()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'created_at' => ['2024-01-01', '2024-01-31'],
        ]);

        $this->assertEquals('2024-01-01 00:00:00', $dto->created_at[0]);
        $this->assertEquals('2024-01-31 23:59:59', $dto->created_at[1]);
    }

    #[Test]
    public function it_normalizes_updated_at_range_to_start_and_end_of_day()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'updated_at' => ['2024-02-01', '2024-02-05'],
        ]);

        $this->assertEquals('2024-02-01 00:00:00', $dto->updated_at[0]);
        $this->assertEquals('2024-02-05 23:59:59', $dto->updated_at[1]);
    }

    #[Test]
    public function it_converts_dto_to_array_with_all_fields()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => 1,
            'metric' => 'courses_completed',
            'target_value' => 10,
            'perPage' => 'all',
        ]);

        $array = $dto->toArray();

        $this->assertEquals(1, $array['achievement_id']);
        $this->assertEquals('courses_completed', $array['metric']);
        $this->assertEquals(10, $array['target_value']);
        $this->assertEquals('all', $array['perPage']);
        $this->assertArrayHasKey('orderColumn', $array);
        $this->assertArrayHasKey('orderDirection', $array);
        $this->assertArrayHasKey('created_at', $array);
        $this->assertArrayHasKey('updated_at', $array);
    }
}
