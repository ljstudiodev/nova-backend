<?php

namespace DTO\Repository;

use App\DTO\Repository\CountryRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Course Test',
        ];

        $dto = CountryRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'Course Test',
        ];
        $dto = CountryRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
    }

}
