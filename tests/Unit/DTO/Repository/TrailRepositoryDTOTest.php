<?php

namespace DTO\Repository;

use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'John Doe',
            'created_by' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = TrailRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['created_by'], $dto->created_by);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'John Doe',
            'created_by' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = TrailRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($data['name'], $array['name']);
        $this->assertEquals($data['created_by'], $array['created_by']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'John Doe',
            'created_by' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = TrailRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsInt($dto->created_by);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = TrailRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
