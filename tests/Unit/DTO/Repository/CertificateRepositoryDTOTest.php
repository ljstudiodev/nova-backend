<?php

namespace Tests\Unit\DTO\Repository;

use App\DTO\Repository\CertificateRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = CertificateRepositoryDTO::fromArray([
            'user_id' => 3,
            'course_id' => 7,
            'supervisor_id' => 9,
            'due_date' => '2027-01-01 00:00:00',
            'is_active' => false,
            'perPage' => 'all',
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
            'created_at' => ['2026-01-01', '2026-12-31'],
            'updated_at' => ['2026-02-01', '2026-11-30'],
        ]);

        $this->assertSame(3, $dto->user_id);
        $this->assertSame(7, $dto->course_id);
        $this->assertSame(9, $dto->supervisor_id);
        $this->assertSame('2027-01-01 00:00:00', $dto->due_date);
        $this->assertFalse($dto->is_active);
        $this->assertSame('all', $dto->perPage);
        $this->assertSame('id', $dto->orderColumn);
        $this->assertSame(OrderDirection::ASC, $dto->orderDirection);
        $this->assertSame(['2026-01-01', '2026-12-31'], $dto->created_at);
        $this->assertSame(['2026-02-01', '2026-11-30'], $dto->updated_at);
    }

    #[Test]
    public function it_defaults_every_missing_key_to_null()
    {
        $dto = CertificateRepositoryDTO::fromArray([]);

        $this->assertNull($dto->user_id);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->supervisor_id);
        $this->assertNull($dto->due_date);
        $this->assertNull($dto->is_active);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_accepts_arrays_of_ids_for_user_and_course()
    {
        $dto = CertificateRepositoryDTO::fromArray(['user_id' => [1, 2], 'course_id' => [3, 4]]);

        $this->assertSame([1, 2], $dto->user_id);
        $this->assertSame([3, 4], $dto->course_id);
    }

    #[Test]
    public function it_keeps_is_active_as_a_boolean_and_not_a_string()
    {
        // Regressão: com ?string o false virava "" e o filtro de legado nunca era aplicado.
        $dto = CertificateRepositoryDTO::fromArray(['is_active' => false]);

        $this->assertSame(false, $dto->is_active);
    }

    #[Test]
    public function to_array_only_exposes_persistable_columns()
    {
        $array = CertificateRepositoryDTO::fromArray([
            'user_id' => 1,
            'course_id' => 2,
            'supervisor_id' => 99,
            'due_date' => '2027-01-01 00:00:00',
            'is_active' => true,
            'perPage' => 10,
        ])->toArray();

        $this->assertSame([
            'user_id' => 1,
            'course_id' => 2,
            'due_date' => '2027-01-01 00:00:00',
        ], $array);
        $this->assertArrayNotHasKey('supervisor_id', $array, 'supervisor_id é apenas filtro do list e não persiste');
        $this->assertArrayNotHasKey('is_active', $array, 'is_active é coluna gerada');
    }
}
