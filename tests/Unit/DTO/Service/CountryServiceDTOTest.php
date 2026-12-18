<?php

namespace Tests\Unit\DTO\Service;

use App\DTO\Service\CountryServiceDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $dto = CountryServiceDTO::fromArray([
            'name' => 'Brazil',
            'perPage' => 15,
            'orderColumn' => 'name',
            'orderDirection' => 'DESC',
            'created_at' => ['2025-01-01', '2025-01-31'],
            'updated_at' => ['2025-02-01', '2025-02-28'],
        ]);

        $this->assertEquals('Brazil', $dto->name);
        $this->assertEquals(15, $dto->perPage);
        $this->assertEquals('name', $dto->orderColumn);
        $this->assertSame(OrderDirection::DESC, $dto->orderDirection);
        $this->assertEquals(['2025-01-01 00:00:00', '2025-01-31 23:59:59'], $dto->created_at);
        $this->assertEquals(['2025-02-01 00:00:00', '2025-02-28 23:59:59'], $dto->updated_at);
    }

    #[Test]
    public function it_defaults_everything_to_null_when_array_is_empty()
    {
        $dto = CountryServiceDTO::fromArray([]);

        $this->assertNull($dto->name);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_sets_null_order_direction_when_value_is_invalid()
    {
        $dto = CountryServiceDTO::fromArray(['orderDirection' => 'SIDEWAYS']);

        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_keeps_per_page_all()
    {
        $dto = CountryServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertEquals('all', $dto->perPage);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $dto = CountryServiceDTO::fromArray([
            'name' => 'Brazil',
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2025-01-01', '2025-01-31'],
        ]);

        $array = $dto->toArray();

        $this->assertEquals('Brazil', $array['name']);
        $this->assertEquals(10, $array['perPage']);
        $this->assertEquals('name', $array['orderColumn']);
        $this->assertSame(OrderDirection::ASC, $array['orderDirection']);
        $this->assertEquals(['2025-01-01 00:00:00', '2025-01-31 23:59:59'], $array['created_at']);
        $this->assertNull($array['updated_at']);
    }
}
