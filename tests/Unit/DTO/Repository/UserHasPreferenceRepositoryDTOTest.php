<?php

namespace Tests\Unit\DTO\Repository;

use App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserHasPreferenceRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_int()
    {
        $userId = 123;
        $dto = UserHasPreferenceRepositoryDTO::fromInt($userId);

        $this->assertInstanceOf(UserHasPreferenceRepositoryDTO::class, $dto);
        $this->assertEquals($userId, $dto->user_id);
    }

    #[Test]
    public function it_converts_to_array()
    {
        $userId = 456;
        $dto = UserHasPreferenceRepositoryDTO::fromInt($userId);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('user_id', $array);
        $this->assertEquals($userId, $array['user_id']);
    }

    #[Test]
    public function it_is_readonly()
    {
        $dto = UserHasPreferenceRepositoryDTO::fromInt(1);

        $reflection = new \ReflectionClass($dto);
        $this->assertTrue($reflection->isReadOnly());
    }

    #[Test]
    public function it_has_correct_user_id_property()
    {
        $userId = 789;
        $dto = UserHasPreferenceRepositoryDTO::fromInt($userId);

        $this->assertIsInt($dto->user_id);
        $this->assertEquals($userId, $dto->user_id);
    }
}
