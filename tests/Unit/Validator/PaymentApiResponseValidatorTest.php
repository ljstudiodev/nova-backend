<?php

namespace Tests\Unit\Validator;

use App\DTO\Response\Payment\PaymentCreateAuthorizeResponseDTO;
use App\Validators\Payment\PaymentApiResponseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentApiResponseValidatorTest extends TestCase
{
    #[Test]
    #[DataProvider('statuses')]
    public function it_accepts_every_documented_status(string $status)
    {
        (new PaymentApiResponseValidator())->validateAuthorizeResponse(PaymentCreateAuthorizeResponseDTO::fromResponse((object) json_decode(json_encode(['status' => $status]))));

        $this->addToAssertionCount(1);
    }

    public static function statuses(): array
    {
        return [['AUTHORIZED'], ['APPROVED'], ['DENIED'], ['ERROR']];
    }

    #[Test]
    public function it_rejects_a_missing_status()
    {
        $this->expectException(ValidationException::class);
        (new PaymentApiResponseValidator())->validateAuthorizeResponse(PaymentCreateAuthorizeResponseDTO::fromResponse((object) json_decode(json_encode([]))));
    }

    #[Test]
    public function it_rejects_an_unknown_status()
    {
        $this->expectException(ValidationException::class);
        (new PaymentApiResponseValidator())->validateAuthorizeResponse(PaymentCreateAuthorizeResponseDTO::fromResponse((object) json_decode(json_encode(['status' => 'WHATEVER']))));
    }

    #[Test]
    public function it_accepts_a_full_response_with_optional_fields()
    {
        (new PaymentApiResponseValidator())->validateAuthorizeResponse(PaymentCreateAuthorizeResponseDTO::fromResponse((object) json_decode(json_encode([
            'status' => 'APPROVED', 'payment_id' => 'pay-1', 'transaction_id' => 'pay-1', 'brand' => 'VISA',
            'amount' => '6000', 'authorization_code' => 'A1', 'additional_data' => ['x' => 'y'],
        ]))));

        $this->addToAssertionCount(1);
    }
}
