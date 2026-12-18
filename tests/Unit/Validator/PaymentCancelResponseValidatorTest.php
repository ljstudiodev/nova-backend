<?php

namespace Tests\Unit\Validator;

use App\DTO\Response\Payment\PaymentCancelResponseDTO;
use App\Validators\Payment\PaymentApiResponseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentCancelResponseValidatorTest extends TestCase
{
    #[Test]
    #[DataProvider('documentedStatuses')]
    public function it_accepts_every_documented_cancel_status(string $status)
    {
        $this->validate(['status' => $status, 'payment_id' => 'pay-1', 'amount' => 5000]);

        $this->addToAssertionCount(1);
    }

    public static function documentedStatuses(): array
    {
        return [['CANCELED'], ['REFUNDED'], ['DENIED'], ['ERROR']];
    }

    #[Test]
    #[DataProvider('invalidResponses')]
    public function it_rejects_an_invalid_response(array $data)
    {
        $this->expectException(ValidationException::class);

        $this->validate($data);
    }

    public static function invalidResponses(): array
    {
        return [
            'missing status' => [['payment_id' => 'pay-1']],
            'status of another operation' => [['status' => 'APPROVED']],
        ];
    }

    #[Test]
    public function the_dto_maps_every_documented_field()
    {
        $data = [
            'idempotency_key' => 'k', 'seller_id' => 's', 'request_id' => 'r', 'payment_id' => 'p',
            'order_id' => 'o', 'amount' => 5000, 'cashout_amount' => 100, 'currency' => 'BRL',
            'status' => 'CANCELED', 'reason_code' => '00', 'reason_message' => 'OK',
            'canceled_at' => '2020-07-01T02:15:03.603Z', 'custom_key' => 'c-1',
        ];

        $this->assertSame($data, PaymentCancelResponseDTO::fromResponse((object) $data)->toArray());
    }

    private function validate(array $data): void
    {
        (new PaymentApiResponseValidator())->validateCancelResponse(
            PaymentCancelResponseDTO::fromResponse((object) $data)
        );
    }
}
