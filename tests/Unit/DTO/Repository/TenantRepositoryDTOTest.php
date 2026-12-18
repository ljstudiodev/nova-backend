<?php

namespace DTO\Repository;

use App\DTO\Repository\TenantRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TenantRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Test Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = TenantRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['dominant_color'], $dto->dominant_color);
        $this->assertEquals($data['secondary_color'], $dto->secondary_color);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'My Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = TenantRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('name', $array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->dominant_color, $array['dominant_color']);
        $this->assertEquals($dto->secondary_color, $array['secondary_color']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Tenant Company',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = TenantRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->dominant_color);
        $this->assertIsString($dto->secondary_color);
        $this->assertIsInt(10);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = TenantRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
