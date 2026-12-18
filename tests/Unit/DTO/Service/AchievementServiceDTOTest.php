<?php

namespace DTO\Service;

use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_empty_array_with_null_fields()
    {
        $dto = AchievementServiceDTO::fromArray([]);

        $this->assertInstanceOf(AchievementServiceDTO::class, $dto);
        $this->assertNull($dto->name);
        $this->assertNull($dto->created_by);
        $this->assertNull($dto->level);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_creates_dto_from_array_with_scalar_fields()
    {
        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Course',
            'created_by' => 1,
            'family_key' => 'onboarding',
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
            'description' => 'desc',
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => 'ASC',
        ]);

        $this->assertEquals('First Course', $dto->name);
        $this->assertEquals(1, $dto->created_by);
        $this->assertEquals('onboarding', $dto->family_key);
        $this->assertEquals('gold', $dto->level);
        $this->assertEquals('trophy', $dto->icon_key);
        $this->assertEquals('#b91c1c', $dto->background_color);
        $this->assertTrue($dto->is_active);
        $this->assertEquals('desc', $dto->description);
        $this->assertEquals(10, $dto->perPage);
        $this->assertEquals('name', $dto->orderColumn);
        $this->assertEquals(OrderDirection::ASC, $dto->orderDirection);
    }

    #[Test]
    public function it_returns_null_order_direction_for_invalid_value()
    {
        $dto = AchievementServiceDTO::fromArray(['orderDirection' => 'sideways']);

        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_normalizes_created_at_range_to_start_and_end_of_day()
    {
        $dto = AchievementServiceDTO::fromArray([
            'created_at' => ['2024-01-01', '2024-01-31'],
        ]);

        $this->assertEquals('2024-01-01 00:00:00', $dto->created_at[0]);
        $this->assertEquals('2024-01-31 23:59:59', $dto->created_at[1]);
    }

    #[Test]
    public function it_normalizes_updated_at_range_to_start_and_end_of_day()
    {
        $dto = AchievementServiceDTO::fromArray([
            'updated_at' => ['2024-02-01', '2024-02-05'],
        ]);

        $this->assertEquals('2024-02-01 00:00:00', $dto->updated_at[0]);
        $this->assertEquals('2024-02-05 23:59:59', $dto->updated_at[1]);
    }

    #[Test]
    public function it_converts_dto_to_array_with_all_fields()
    {
        $dto = AchievementServiceDTO::fromArray([
            'name' => 'First Course',
            'created_by' => 1,
            'level' => 'gold',
            'perPage' => 'all',
        ]);

        $array = $dto->toArray();

        $this->assertEquals('First Course', $array['name']);
        $this->assertEquals(1, $array['created_by']);
        $this->assertEquals('gold', $array['level']);
        $this->assertEquals('all', $array['perPage']);
        $this->assertArrayHasKey('orderColumn', $array);
        $this->assertArrayHasKey('orderDirection', $array);
        $this->assertArrayHasKey('created_at', $array);
        $this->assertArrayHasKey('updated_at', $array);
    }

    #[Test]
    public function it_reads_user_id_and_seen_at_from_array()
    {
        $dto = AchievementServiceDTO::fromArray(['user_id' => 5, 'seen_at' => '2026-10-09 10:00:00']);

        $this->assertEquals(5, $dto->user_id);
        $this->assertEquals('2026-10-09 10:00:00', $dto->seen_at);
    }

    #[Test]
    public function it_defaults_user_id_and_seen_at_to_null()
    {
        $dto = AchievementServiceDTO::fromArray([]);

        $this->assertNull($dto->user_id);
        $this->assertNull($dto->seen_at);
    }

    #[Test]
    public function it_includes_user_id_and_seen_at_in_to_array()
    {
        $array = AchievementServiceDTO::fromArray(['user_id' => 5, 'seen_at' => '2026-10-09 10:00:00'])->toArray();

        $this->assertEquals(5, $array['user_id']);
        $this->assertEquals('2026-10-09 10:00:00', $array['seen_at']);
    }
}
