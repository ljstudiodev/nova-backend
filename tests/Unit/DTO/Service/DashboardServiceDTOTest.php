<?php

namespace DTO\Service;

use App\DTO\Service\DashboardServiceDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_empty_array_with_null_fields()
    {
        $dto = DashboardServiceDTO::fromArray([]);

        $this->assertInstanceOf(DashboardServiceDTO::class, $dto);
        $this->assertNull($dto->tenant_id);
        $this->assertNull($dto->customer_id);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->time_range);
        $this->assertNull($dto->perPage);
    }

    #[Test]
    public function it_creates_dto_from_array_with_scalar_fields()
    {
        $dto = DashboardServiceDTO::fromArray([
            'tenant_id' => 1,
            'customer_id' => 2,
            'course_id' => 3,
            'time_range' => 'week',
            'perPage' => 15,
        ]);

        $this->assertEquals(1, $dto->tenant_id);
        $this->assertEquals(2, $dto->customer_id);
        $this->assertEquals(3, $dto->course_id);
        $this->assertEquals('week', $dto->time_range);
        $this->assertEquals(15, $dto->perPage);
    }

    #[Test]
    public function it_creates_dto_from_array_with_array_fields()
    {
        $dto = DashboardServiceDTO::fromArray([
            'tenant_id' => [1, 2],
            'customer_id' => [3, 4],
            'course_id' => [5, 6],
        ]);

        $this->assertEquals([1, 2], $dto->tenant_id);
        $this->assertEquals([3, 4], $dto->customer_id);
        $this->assertEquals([5, 6], $dto->course_id);
    }

    #[Test]
    public function it_creates_dto_with_perpage_as_all()
    {
        $dto = DashboardServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertEquals('all', $dto->perPage);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $dto = DashboardServiceDTO::fromArray([
            'tenant_id' => 1,
            'customer_id' => 2,
            'course_id' => [3, 4],
            'time_range' => 'month',
            'perPage' => 'all',
        ]);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals([
            'tenant_id' => 1,
            'customer_id' => 2,
            'course_id' => [3, 4],
            'time_range' => 'month',
            'perPage' => 'all',
            'granularity' => null,
        ], $array);
    }

    #[Test]
    public function it_converts_empty_dto_to_array_with_null_values()
    {
        $dto = DashboardServiceDTO::fromArray([]);

        $array = $dto->toArray();

        $this->assertEquals([
            'tenant_id' => null,
            'customer_id' => null,
            'course_id' => null,
            'time_range' => null,
            'perPage' => null,
            'granularity' => null,
        ], $array);
    }

    #[Test]
    public function it_carries_granularity_and_defaults_to_null()
    {
        $this->assertNull(DashboardServiceDTO::fromArray([])->granularity);

        $dto = DashboardServiceDTO::fromArray(['granularity' => 'week']);

        $this->assertSame('week', $dto->granularity);
        $this->assertSame('week', $dto->toArray()['granularity']);
    }
}
