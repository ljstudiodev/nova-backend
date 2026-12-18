<?php

namespace Tests\Unit\Validator;

use App\DTO\Response\Payment\PaymentGetByIdempotentKeyResponseDTO;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\Enums\Payment\PaymentApiEndpointsEnum;
use App\Models\Payment;
use App\Validators\Payment\PaymentRecordManagementResponseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentRecordManagementResponseValidatorTest extends TestCase
{
    private const ENDPOINT = PaymentApiEndpointsEnum::PAYMENT_GET_TRANSACTION;

    #[Test]
    public function it_accepts_a_known_payment_with_status()
    {
        Payment::factory()->create(['transaction_id' => 'pay-1']);

        (new PaymentRecordManagementResponseValidator())->validate(
            self::ENDPOINT,
            PaymentGetTransactionResponseDTO::fromResponse((object) json_decode(json_encode(['payment_id' => 'pay-1', 'status' => 'APPROVED'])))
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_rejects_an_unknown_payment_id()
    {
        $this->expectException(ValidationException::class);

        (new PaymentRecordManagementResponseValidator())->validate(
            self::ENDPOINT,
            PaymentGetTransactionResponseDTO::fromResponse((object) json_decode(json_encode(['payment_id' => 'nope', 'status' => 'APPROVED'])))
        );
    }

    #[Test]
    public function it_rejects_a_missing_status()
    {
        Payment::factory()->create(['transaction_id' => 'pay-1']);
        $this->expectException(ValidationException::class);

        (new PaymentRecordManagementResponseValidator())->validate(
            self::ENDPOINT,
            PaymentGetTransactionResponseDTO::fromResponse((object) json_decode(json_encode(['payment_id' => 'pay-1'])))
        );
    }

    #[Test]
    public function it_accepts_a_known_idempotency_key_with_status()
    {
        Payment::factory()->create(['transaction_id' => 'pay-1', 'key_create_authorization' => 'fd23d518-e622-4744-bc1f-3870f23610de']);

        (new PaymentRecordManagementResponseValidator())->validateByIdempotencyKey(self::ENDPOINT, $this->byKey('APPROVED'));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_rejects_an_undocumented_status_by_idempotency_key()
    {
        Payment::factory()->create(['transaction_id' => 'pay-1', 'key_create_authorization' => 'fd23d518-e622-4744-bc1f-3870f23610de']);
        $this->expectException(ValidationException::class);

        (new PaymentRecordManagementResponseValidator())->validateByIdempotencyKey(self::ENDPOINT, $this->byKey('SOMETHING_NEW'));
    }

    private function byKey(string $status): PaymentGetByIdempotentKeyResponseDTO
    {
        return PaymentGetByIdempotentKeyResponseDTO::fromResponse((object) json_decode(json_encode([
            'idempotency_key' => 'fd23d518-e622-4744-bc1f-3870f23610de',
            'items' => [['type' => 'response', 'content' => ['payment_id' => 'pay-1', 'status' => $status]]],
        ])));
    }
}
