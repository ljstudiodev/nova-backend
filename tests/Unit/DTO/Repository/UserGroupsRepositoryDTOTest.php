<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserGroupsRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserGroupsRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [1,2,3];

        $dto = UserGroupsRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->groups);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [1,2,3];

        $dto = UserGroupsRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->groups);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->groups, $array);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [1,2,3];

        $dto = UserGroupsRepositoryDTO::fromArray($data);

        $this->assertIsArray($dto->groups);
    }

}
