<?php

namespace Tests\Unit\DTO\Response;

use App\DTO\Response\Payment\PaymentGetByIdempotentKeyResponseDTO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PaymentGetByIdempotentKeyResponseDTOTest extends TestCase
{
    #[Test]
    public function it_takes_status_and_payment_id_from_the_latest_response_including_nested_items()
    {
        $dto = PaymentGetByIdempotentKeyResponseDTO::fromResponse(json_decode(json_encode([
            'rel' => 'PIX',
            'idempotency_key' => 'key-1',
            'registered_at' => '2026-10-28T13:18:31.690Z',
            'items' => [
                ['type' => 'request', 'content' => ['status' => 'IGNORED']],
                ['type' => 'response', 'content' => ['status' => 'PENDING', 'payment_id' => 'pay-1']],
                ['type' => 'PIX_CONFIRM', 'rel' => 'PIX', 'items' => [
                    ['type' => 'response', 'content' => ['status' => 'APPROVED']],
                ]],
            ],
        ])));

        $this->assertSame('APPROVED', $dto->status);
        $this->assertSame('pay-1', $dto->payment_id);
        $this->assertSame('PIX', $dto->items[2]['rel']);
        $this->assertNull($dto->items[2]['content']);
        $this->assertSame($dto->status, $dto->toArray()['status']);
    }

    #[Test]
    public function it_strips_sensitive_card_data_from_the_content()
    {
        $dto = PaymentGetByIdempotentKeyResponseDTO::fromResponse((object) json_decode(json_encode(['items' => [[
            'type' => 'request',
            'content' => ['card' => [
                'brand' => 'VISA',
                'number' => '4111111111111111',
                'number_token' => 't',
                'security_code' => '123',
                'cardholder_name' => 'ALUNO',
            ]],
        ]]])));

        $this->assertSame(['brand' => 'VISA'], $dto->items[0]['content']['card']);
    }

    #[Test]
    public function it_handles_an_empty_response()
    {
        $dto = PaymentGetByIdempotentKeyResponseDTO::fromResponse((object) json_decode(json_encode([])));

        $this->assertSame([], $dto->items);
        $this->assertNull($dto->status);
        $this->assertNull($dto->payment_id);
    }
}
