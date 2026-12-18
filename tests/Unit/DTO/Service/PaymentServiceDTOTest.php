<?php

namespace Tests\Unit\DTO\Service;

use App\DTO\Service\PaymentServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => 5,
            'course_id' => 9,
            'transaction_id' => 'tx_abc123',
            'name' => 'John Doe',
            'doc' => '12345678900',
            'value_paid' => 19999,
            'payment_method' => PaymentMethod::INSTANT_TRANSFER->value,
            'payment_status' => PaymentStatus::PENDING->value,
            'card_brand' => PaymentCardBrand::VISA->value,
            'card_number' => 4111111111111111,
            'installments' => 3,
            'perPage' => 25,
            'orderColumn' => 'created_at',
            'orderDirection' => OrderDirection::DESC->value,
            'created_at' => ['2026-01-01', '2026-01-31'],
            'updated_at' => ['2026-02-01', '2026-02-28'],
        ];

        $dto = PaymentServiceDTO::fromArray($data);

        $this->assertEquals(5, $dto->user_id);
        $this->assertEquals(9, $dto->course_id);
        $this->assertEquals('tx_abc123', $dto->transaction_id);
        $this->assertEquals('John Doe', $dto->name);
        $this->assertEquals('12345678900', $dto->doc);
        $this->assertEquals(19999, $dto->value_paid);
        $this->assertEquals(PaymentMethod::INSTANT_TRANSFER->value, $dto->payment_method);
        $this->assertEquals(PaymentStatus::PENDING->value, $dto->payment_status);
        $this->assertSame('VISA', $dto->card_brand);
        $this->assertEquals(4111111111111111, $dto->card_number);
        $this->assertEquals(3, $dto->installments);
        $this->assertEquals(25, $dto->perPage);
        $this->assertEquals('created_at', $dto->orderColumn);
        $this->assertEquals(OrderDirection::DESC, $dto->orderDirection);
        $this->assertEquals(['2026-01-01', '2026-01-31'], $dto->created_at);
        $this->assertEquals(['2026-02-01', '2026-02-28'], $dto->updated_at);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => 1,
            'course_id' => 2,
            'transaction_id' => 'tx_x',
            'name' => 'Jane',
            'doc' => '00011122233',
            'value_paid' => 50.0,
            'payment_method' => PaymentMethod::CREDIT->value,
            'installments' => 2,
        ];

        $dto = PaymentServiceDTO::fromArray($data);
        $array = $dto->toCrudArray();

        $this->assertIsArray($array);
        $this->assertEquals(1, $array['user_id']);
        $this->assertEquals(2, $array['course_id']);
        $this->assertEquals('tx_x', $array['transaction_id']);
        $this->assertEquals('Jane', $array['name']);
        $this->assertEquals(50.0, $array['value_paid']);
        $this->assertEquals(PaymentMethod::CREDIT->value, $array['payment_method']);
        $this->assertEquals(2, $dto->toCreateAuthorizeArray()['number_installments']);
    }

    #[Test]
    public function it_keeps_pagination_keys_in_camel_case_when_serializing()
    {
        $dto = PaymentServiceDTO::fromArray([
            'perPage' => 10,
            'orderColumn' => 'created_at',
            'orderDirection' => OrderDirection::ASC->value,
        ]);
        $array = $dto->toCrudArray();

        $this->assertArrayHasKey('perPage', $array);
        $this->assertArrayHasKey('orderColumn', $array);
        $this->assertArrayHasKey('orderDirection', $array);
        $this->assertArrayNotHasKey('per_page', $array);
        $this->assertArrayNotHasKey('order_column', $array);
        $this->assertArrayNotHasKey('order_direction', $array);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = PaymentServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
