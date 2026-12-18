<?php

namespace Tests\Unit\Rules;

use App\Enums\Payment\PaymentMethod;
use App\Rules\PaymentResponseValueRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentResponseValueRuleTest extends TestCase
{
    private function getErrors(mixed $value, mixed $paymentMethod): array
    {
        $errors = [];
        $rule = (new PaymentResponseValueRule())->setData(['payment_method' => $paymentMethod]);
        $rule->validate('value', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_free_with_zero_value_as_enum()
    {
        $this->assertEmpty($this->getErrors(0, PaymentMethod::FREE));
    }

    #[Test]
    public function it_passes_for_free_with_zero_value_as_string()
    {
        $this->assertEmpty($this->getErrors(0, PaymentMethod::FREE->value));
    }

    #[Test]
    public function it_fails_for_free_with_positive_value_as_enum()
    {
        $this->assertNotEmpty($this->getErrors(100, PaymentMethod::FREE));
    }

    #[Test]
    public function it_fails_for_free_with_positive_value_as_string()
    {
        $this->assertNotEmpty($this->getErrors(100, PaymentMethod::FREE->value));
    }

    #[Test]
    public function it_passes_for_paid_methods_with_positive_value()
    {
        foreach ([PaymentMethod::INSTANT_TRANSFER, PaymentMethod::DEBIT, PaymentMethod::CREDIT] as $method) {
            $this->assertEmpty($this->getErrors(100, $method), $method->value);
            $this->assertEmpty($this->getErrors(100, $method->value), $method->value);
        }
    }

    #[Test]
    public function it_does_not_fail_when_payment_method_is_missing()
    {
        $errors = [];
        (new PaymentResponseValueRule())->validate('value', 100, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });

        $this->assertEmpty($errors);
    }
}
