<?php

namespace Tests\Unit\DTO\Service;

use App\DTO\Service\ApiExceptionServiceDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = ApiExceptionServiceDTO::fromArray([
            'perPage' => 25,
            'orderColumn' => 'type',
            'orderDirection' => 'DESC',
            'created_at' => ['2026-01-01', '2026-12-31'],
            'updated_at' => ['2026-02-01', '2026-11-30'],
        ]);

        $this->assertSame(25, $dto->perPage);
        $this->assertSame('type', $dto->orderColumn);
        $this->assertSame(OrderDirection::DESC, $dto->orderDirection);
        $this->assertSame(['2026-01-01', '2026-12-31'], $dto->created_at);
        $this->assertSame(['2026-02-01', '2026-11-30'], $dto->updated_at);
    }

    #[Test]
    public function it_accepts_all_as_per_page()
    {
        $this->assertSame('all', ApiExceptionServiceDTO::fromArray(['perPage' => 'all'])->perPage);
    }

    #[Test]
    public function it_defaults_every_missing_key_to_null()
    {
        $dto = ApiExceptionServiceDTO::fromArray([]);

        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_converts_the_order_direction_string_to_the_enum()
    {
        $this->assertSame(OrderDirection::DESC, ApiExceptionServiceDTO::fromArray(['orderDirection' => 'DESC'])->orderDirection);
        $this->assertSame(OrderDirection::ASC, ApiExceptionServiceDTO::fromArray(['orderDirection' => 'ASC'])->orderDirection);
        $this->assertNull(ApiExceptionServiceDTO::fromArray(['orderDirection' => 'sideways'])->orderDirection);
        $this->assertNull(ApiExceptionServiceDTO::fromArray([])->orderDirection);
    }

    #[Test]
    public function it_exposes_every_field_in_to_array()
    {
        $array = ApiExceptionServiceDTO::fromArray([
            'perPage' => 5,
            'orderColumn' => 'url',
            'orderDirection' => 'ASC',
        ])->toArray();

        $this->assertSame(['perPage', 'orderColumn', 'orderDirection', 'created_at', 'updated_at'], array_keys($array));
        $this->assertSame(5, $array['perPage']);
        $this->assertSame('url', $array['orderColumn']);
        $this->assertSame(OrderDirection::ASC, $array['orderDirection']);
        $this->assertNull($array['created_at']);
    }

    #[Test]
    public function it_round_trips_through_to_array()
    {
        $original = ApiExceptionServiceDTO::fromArray([
            'perPage' => 'all',
            'orderColumn' => 'method',
            'created_at' => ['2026-01-01', '2026-02-01'],
        ]);

        $this->assertEquals($original, ApiExceptionServiceDTO::fromArray($original->toArray()));
    }
}
