<?php

namespace DTO\Repository;

use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = UserAchievementRepositoryDTO::fromArray([
            'user_id' => 1,
            'achievement_id' => 2,
        ]);

        $this->assertEquals(1, $dto->user_id);
        $this->assertEquals(2, $dto->achievement_id);
    }

    #[Test]
    public function it_defaults_seen_at_to_null_when_not_provided()
    {
        $dto = UserAchievementRepositoryDTO::fromArray([
            'user_id' => 1,
            'achievement_id' => 2,
        ]);

        $this->assertNull($dto->seen_at);
    }

    #[Test]
    public function it_keeps_seen_at_when_provided()
    {
        $dto = UserAchievementRepositoryDTO::fromArray([
            'user_id' => 1,
            'achievement_id' => 2,
            'seen_at' => '2026-10-09 10:00:00',
        ]);

        $this->assertEquals('2026-10-09 10:00:00', $dto->seen_at);
    }

}
