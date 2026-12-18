<?php

namespace DTO\Service;

use App\DTO\Service\CertificateServiceDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = CertificateServiceDTO::fromArray([
            'user_id' => 3,
            'course_id' => 7,
            'supervisor_id' => 9,
            'certificate_hash' => 'abc-123',
            'due_date' => '2027-01-01 00:00:00',
            'is_active' => false,
            'perPage' => 15,
            'orderColumn' => 'due_date',
            'orderDirection' => 'DESC',
            'created_at' => ['2026-01-01', '2026-12-31'],
            'updated_at' => ['2026-02-01', '2026-11-30'],
        ]);

        $this->assertSame(3, $dto->user_id);
        $this->assertSame(7, $dto->course_id);
        $this->assertSame(9, $dto->supervisor_id);
        $this->assertSame('abc-123', $dto->certificate_hash);
        $this->assertSame('2027-01-01 00:00:00', $dto->due_date);
        $this->assertFalse($dto->is_active);
        $this->assertSame(15, $dto->perPage);
        $this->assertSame('due_date', $dto->orderColumn);
        $this->assertSame(OrderDirection::DESC, $dto->orderDirection);
        $this->assertSame(['2026-01-01', '2026-12-31'], $dto->created_at);
        $this->assertSame(['2026-02-01', '2026-11-30'], $dto->updated_at);
    }

    #[Test]
    public function it_defaults_every_missing_key_to_null()
    {
        $dto = CertificateServiceDTO::fromArray([]);

        $this->assertNull($dto->user_id);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->supervisor_id);
        $this->assertNull($dto->certificate_hash);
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
        $dto = CertificateServiceDTO::fromArray(['user_id' => [1, 2], 'course_id' => [3, 4, 5]]);

        $this->assertSame([1, 2], $dto->user_id);
        $this->assertSame([3, 4, 5], $dto->course_id);
        $this->assertSame([1, 2], $dto->toArray()['user_id']);
    }

    #[Test]
    public function it_converts_the_order_direction_string_to_the_enum()
    {
        $this->assertSame(OrderDirection::DESC, CertificateServiceDTO::fromArray(['orderDirection' => 'DESC'])->orderDirection);
        $this->assertSame(OrderDirection::ASC, CertificateServiceDTO::fromArray(['orderDirection' => 'ASC'])->orderDirection);
        $this->assertNull(CertificateServiceDTO::fromArray(['orderDirection' => 'sideways'])->orderDirection);
        $this->assertNull(CertificateServiceDTO::fromArray([])->orderDirection);
    }

    #[Test]
    public function it_reads_user_id_from_user_id_and_not_from_student_id()
    {
        $dto = CertificateServiceDTO::fromArray(['student_id' => 5]);

        $this->assertNull($dto->user_id);
    }

    #[Test]
    public function it_exposes_every_field_in_to_array()
    {
        $array = CertificateServiceDTO::fromArray([
            'user_id' => 1,
            'course_id' => 2,
        ])->toArray();

        $this->assertSame([
            'user_id',
            'course_id',
            'supervisor_id',
            'certificate_hash',
            'due_date',
            'is_active',
            'perPage',
            'orderColumn',
            'orderDirection',
            'created_at',
            'updated_at',
        ], array_keys($array));
        $this->assertSame(1, $array['user_id']);
        $this->assertSame(2, $array['course_id']);
    }

    #[Test]
    public function it_round_trips_through_to_array()
    {
        $original = CertificateServiceDTO::fromArray([
            'user_id' => 4,
            'course_id' => 8,
            'due_date' => '2027-05-05 10:00:00',
        ]);

        $copy = CertificateServiceDTO::fromArray($original->toArray());

        // "sent" registra as chaves recebidas, por isso o round-trip compara as colunas e nao o objeto inteiro
        $this->assertEquals($original->toArray(), $copy->toArray());
    }
}
