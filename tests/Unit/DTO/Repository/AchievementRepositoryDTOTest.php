<?php

namespace DTO\Repository;

use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_empty_array_with_null_fields()
    {
        $dto = AchievementRepositoryDTO::fromArray([]);

        $this->assertInstanceOf(AchievementRepositoryDTO::class, $dto);
        $this->assertNull($dto->name);
        $this->assertNull($dto->created_by);
        $this->assertNull($dto->family_key);
        $this->assertNull($dto->level);
        $this->assertNull($dto->icon_key);
        $this->assertNull($dto->background_color);
        $this->assertNull($dto->is_active);
        $this->assertNull($dto->description);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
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
            'orderDirection' => null,
            'created_at' => ['2024-01-01', '2024-01-31'],
            'updated_at' => ['2024-02-01', '2024-02-28'],
        ];

        $dto = AchievementRepositoryDTO::fromArray($data);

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
        $this->assertEquals(['2024-01-01', '2024-01-31'], $dto->created_at);
        $this->assertEquals(['2024-02-01', '2024-02-28'], $dto->updated_at);
    }

    #[Test]
    public function it_creates_dto_with_array_shaped_filters()
    {
        $dto = AchievementRepositoryDTO::fromArray([
            'created_by' => [1, 2],
            'level' => ['bronze', 'gold'],
            'icon_key' => ['medal', 'trophy'],
            'background_color' => ['#b91c1c', '#15803d'],
        ]);

        $this->assertEquals([1, 2], $dto->created_by);
        $this->assertEquals(['bronze', 'gold'], $dto->level);
        $this->assertEquals(['medal', 'trophy'], $dto->icon_key);
        $this->assertEquals(['#b91c1c', '#15803d'], $dto->background_color);
    }

    #[Test]
    public function it_converts_dto_to_array_with_only_db_columns()
    {
        $dto = AchievementRepositoryDTO::fromArray([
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
        ]);

        $array = $dto->toArray();

        $this->assertEquals([
            'name' => 'First Course',
            'created_by' => 1,
            'family_key' => 'onboarding',
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
            'description' => 'desc',
        ], $array);
        $this->assertArrayNotHasKey('perPage', $array);
        $this->assertArrayNotHasKey('orderColumn', $array);
    }
}
