<?php

namespace Tests\Unit\DTO\Response;

use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PaymentGetTransactionResponseDTOTest extends TestCase
{
    #[Test]
    public function it_builds_from_a_decoded_response_object()
    {
        $response = json_decode(json_encode([
            'payment_id' => 'pay-1',
            'order_id' => 'IE-1',
            'status' => 'APPROVED',
            'payment' => ['number_installments' => 3, 'card' => ['brand' => 'VISA']],
            'records' => [['rel' => 'authorization', 'authorization_code' => 'A1']],
        ]));

        $dto = PaymentGetTransactionResponseDTO::fromResponse($response);

        $this->assertSame('pay-1', $dto->payment_id);
        $this->assertSame('APPROVED', $dto->status);
        $this->assertSame(3, $dto->number_installments);
        $this->assertSame('VISA', $dto->card_brand);
        $this->assertSame('A1', $dto->records[0]['authorization_code']);
    }
}
