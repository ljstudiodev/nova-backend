<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Payment\PaymentCreateAuthorizeServiceDTO;
use App\Validators\Payment\PaymentApiRequestValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentApiRequestValidatorTest extends TestCase
{
    #[Test]
    public function it_returns_the_body_without_null_or_empty_values()
    {
        $body = (new PaymentApiRequestValidator())->validateAuthorizeRequest($this->dto());

        $this->assertSame('key-1', $body['idempotency_key']);
        $this->assertSame(6000, $body['data']['amount']);
        $this->assertSame('4111111111111111', $body['data']['payment']['card']['number']);
        $this->assertArrayNotHasKey('cashout', $body['data']);
        $this->assertArrayNotHasKey('request_id', $body);
    }

    #[Test]
    #[DataProvider('missingRequired')]
    public function it_requires_the_documented_fields(string $field)
    {
        $this->assertInvalid($field, [$field => null]);
    }

    public static function missingRequired(): array
    {
        return [
            ['idempotency_key'], ['order_id'], ['amount'], ['payment_method'],
            ['transaction_type'], ['number_installments'],
        ];
    }

    #[Test]
    #[DataProvider('invalidEnums')]
    public function it_rejects_values_outside_the_documented_enums(string $dtoField, string $errorKey, string $value)
    {
        $this->assertInvalid($errorKey, [$dtoField => $value]);
    }

    public static function invalidEnums(): array
    {
        return [
            'payment_method' => ['payment_method', 'data.payment.payment_method', 'PIX'],
            'transaction_type' => ['transaction_type', 'data.payment.transaction_type', 'NOPE'],
            'currency' => ['currency', 'data.currency', 'XXX'],
            'brand' => ['card_brand', 'data.payment.card.brand', 'NOPE'],
        ];
    }

    #[Test]
    public function it_rejects_a_card_holder_name_above_26_characters()
    {
        $this->assertInvalid('data.payment.card.cardholder_name', ['card_cardholder_name' => str_repeat('A', 27)]);
    }

    #[Test]
    public function it_rejects_a_security_code_outside_3_to_4_characters()
    {
        $this->assertInvalid('data.payment.card.security_code', ['card_security_code' => '12']);
        $this->assertInvalid('data.payment.card.security_code', ['card_security_code' => '12345']);
    }

    private function assertInvalid(string $errorKey, array $override): void
    {
        try {
            (new PaymentApiRequestValidator())->validateAuthorizeRequest($this->dto($override));
            $this->fail("Expected a ValidationException for {$errorKey}.");
        } catch (ValidationException $e) {
            $this->assertNotEmpty(
                array_filter(array_keys($e->errors()), fn ($key) => $key === $errorKey || str_ends_with($key, '.' . $errorKey)),
                "Expected error on {$errorKey}, got " . implode(', ', array_keys($e->errors()))
            );
        }
    }

    private function dto(array $override = []): PaymentCreateAuthorizeServiceDTO
    {
        return PaymentCreateAuthorizeServiceDTO::fromArray(array_merge([
            'idempotency_key' => 'key-1',
            'order_id' => 'IE-testing-1',
            'amount' => 6000,
            'currency' => 'BRL',
            'payment_method' => 'CREDIT',
            'transaction_type' => 'FULL',
            'number_installments' => 1,
            'card_number' => '4111111111111111',
            'card_expiration_month' => '12',
            'card_expiration_year' => '30',
            'card_cardholder_name' => 'ALUNO TESTE',
            'card_security_code' => '123',
            'card_brand' => 'VISA',
        ], $override));
    }
}
