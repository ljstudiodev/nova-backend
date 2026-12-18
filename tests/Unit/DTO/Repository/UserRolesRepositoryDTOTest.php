<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\Enums\RoleNames;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserRolesRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = RoleNames::ADMIN->value;

        $dto = UserRolesRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->role);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = RoleNames::ADMIN->value;

        $dto = UserRolesRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->role);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->role, $array['roles']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = RoleNames::ADMIN->value;

        $dto = UserRolesRepositoryDTO::fromArray($data);

        $this->assertEquals($data, $dto->role);
    }

}
