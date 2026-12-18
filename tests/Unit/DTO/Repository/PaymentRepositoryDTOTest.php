<?php

namespace Tests\Unit\DTO\Repository;

use App\DTO\Repository\Payment\PaymentRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'id' => 7,
            'transaction_id' => 'tx_xyz',
            'status' => PaymentStatus::APPROVED->value,
            'payment_method' => PaymentMethod::INSTANT_TRANSFER->value,
            'user_id' => 1,
            'course_id' => 2,
            'perPage' => 50,
            'orderColumn' => 'created_at',
            'orderDirection' => OrderDirection::DESC,
            'created_at' => ['2026-01-01', '2026-01-31'],
            'updated_at' => ['2026-02-01', '2026-02-28'],
        ];

        $dto = PaymentRepositoryDTO::fromArray($data);

        $this->assertEquals(7, $dto->id);
        $this->assertEquals('tx_xyz', $dto->transaction_id);
        $this->assertEquals(PaymentStatus::APPROVED->value, $dto->status);
        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER->value, $dto->payment_method);
        $this->assertEquals(1, $dto->user_id);
        $this->assertEquals(2, $dto->course_id);
        $this->assertEquals(50, $dto->perPage);
        $this->assertEquals('created_at', $dto->orderColumn);
        $this->assertEquals(OrderDirection::DESC, $dto->orderDirection);
        $this->assertEquals(['2026-01-01', '2026-01-31'], $dto->created_at);
        $this->assertEquals(['2026-02-01', '2026-02-28'], $dto->updated_at);
    }

    #[Test]
    public function it_handles_arrays_for_status_method_user_course()
    {
        $dto = PaymentRepositoryDTO::fromArray([
            'status' => [PaymentStatus::PENDING, PaymentStatus::APPROVED],
            'payment_method' => [PaymentMethod::INSTANT_TRANSFER, PaymentMethod::DEBIT],
            'user_id' => [1, 2, 3],
            'course_id' => [10, 20],
        ]);

        $this->assertIsArray($dto->status);
        $this->assertIsArray($dto->payment_method);
        $this->assertIsArray($dto->user_id);
        $this->assertIsArray($dto->course_id);
        $this->assertCount(2, $dto->status);
        $this->assertCount(3, $dto->user_id);
    }

    #[Test]
    public function it_creates_dto_from_empty_array_with_all_nulls()
    {
        $dto = PaymentRepositoryDTO::fromArray([]);

        $this->assertNull($dto->id);
        $this->assertNull($dto->transaction_id);
        $this->assertNull($dto->status);
        $this->assertNull($dto->payment_method);
        $this->assertNull($dto->user_id);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
        $this->assertNull($dto->created_at);
        $this->assertNull($dto->updated_at);
    }

    #[Test]
    public function it_serializes_only_db_columns_in_to_array()
    {
        $dto = PaymentRepositoryDTO::fromArray([
            'transaction_id' => 'tx',
            'status' => PaymentStatus::APPROVED->value,
            'payment_method' => PaymentMethod::INSTANT_TRANSFER->value,
            'user_id' => 1,
            'course_id' => 2,
            'perPage' => 10,
            'orderColumn' => 'created_at',
            'orderDirection' => OrderDirection::ASC,
        ]);

        $array = $dto->toArray();

        // toArray retorna apenas as colunas do banco (snake_case)
        $this->assertCount(10, $array);
        $this->assertArrayHasKey('key_invoice', $array);
        $this->assertArrayHasKey('value_paid', $array);
        $this->assertArrayHasKey('order_id', $array);
        $this->assertArrayHasKey('key_create_authorization', $array);
        $this->assertArrayHasKey('key_cancel', $array);
        $this->assertArrayHasKey('transaction_id', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('payment_method', $array);
        $this->assertArrayHasKey('user_id', $array);
        $this->assertArrayHasKey('course_id', $array);

        // Campos de paginacao/ordenacao NAO entram no toArray (sao filtros, nao colunas)
        $this->assertArrayNotHasKey('perPage', $array);
        $this->assertArrayNotHasKey('orderColumn', $array);
        $this->assertArrayNotHasKey('orderDirection', $array);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = PaymentRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
