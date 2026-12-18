<?php

namespace DTO\Repository;

use App\DTO\Repository\DashboardRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_empty_array_with_null_fields()
    {
        $dto = DashboardRepositoryDTO::fromArray([]);

        $this->assertInstanceOf(DashboardRepositoryDTO::class, $dto);
        $this->assertNull($dto->tenant_id);
        $this->assertNull($dto->customer_id);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->time_range);
        $this->assertNull($dto->perPage);
    }

    #[Test]
    public function it_creates_dto_from_array_with_scalar_fields()
    {
        $dto = DashboardRepositoryDTO::fromArray([
            'tenant_id' => 1,
            'customer_id' => 2,
            'course_id' => 3,
            'time_range' => 'day',
            'perPage' => 15,
        ]);

        $this->assertEquals(1, $dto->tenant_id);
        $this->assertEquals(2, $dto->customer_id);
        $this->assertEquals(3, $dto->course_id);
        $this->assertEquals('day', $dto->time_range);
        $this->assertEquals(15, $dto->perPage);
    }

    #[Test]
    public function it_creates_dto_from_array_with_array_fields()
    {
        $dto = DashboardRepositoryDTO::fromArray([
            'tenant_id' => [1, 2],
            'customer_id' => [3, 4],
            'course_id' => [],
        ]);

        $this->assertEquals([1, 2], $dto->tenant_id);
        $this->assertEquals([3, 4], $dto->customer_id);
        $this->assertEquals([], $dto->course_id);
    }

    #[Test]
    public function it_creates_dto_with_perpage_as_all()
    {
        $dto = DashboardRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertEquals('all', $dto->perPage);
    }

    #[Test]
    public function it_carries_granularity_and_defaults_to_null()
    {
        $this->assertNull(DashboardRepositoryDTO::fromArray([])->granularity);
        $this->assertSame('day', DashboardRepositoryDTO::fromArray(['granularity' => 'day'])->granularity);
    }
}
