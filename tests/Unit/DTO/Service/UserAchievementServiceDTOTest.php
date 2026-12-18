<?php

namespace DTO\Service;

use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Enums\AchievementMetrics;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = UserAchievementServiceDTO::fromArray([
            'user_id' => 1,
            'metric' => AchievementMetrics::TRAILS_COMPLETED,
        ]);

        $this->assertEquals(1, $dto->user_id);
        $this->assertEquals(AchievementMetrics::TRAILS_COMPLETED, $dto->metric);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $dto = UserAchievementServiceDTO::fromArray([
            'user_id' => 2,
            'metric' => AchievementMetrics::EXAMS_PASSED,
        ]);

        $array = $dto->toArray();

        $this->assertEquals(2, $array['user_id']);
        $this->assertEquals(AchievementMetrics::EXAMS_PASSED, $array['metric']);
        $this->assertArrayNotHasKey('recorded_value', $array);
    }
}
