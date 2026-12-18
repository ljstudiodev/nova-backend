<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\PaymentCard\PaymentCreateAuthorizationRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentCreateAuthorizationRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_a_valid_credit_card_payment()
    {
        $this->assertSame([], $this->errors($this->valid()));
    }

    #[Test]
    public function it_accepts_a_debit_payment_in_a_single_installment()
    {
        $this->assertSame([], $this->errors(['payment_method' => 'DEBIT', 'installments' => 1] + $this->valid()));
    }

    #[Test]
    public function it_rejects_installments_on_debit()
    {
        $this->assertContains('installments', $this->errors(['payment_method' => 'DEBIT'] + $this->valid()));
    }

    #[Test]
    #[DataProvider('methodsOutsideCard')]
    public function it_rejects_methods_other_than_card(string $method)
    {
        $this->assertContains('payment_method', $this->errors(['payment_method' => $method] + $this->valid()));
    }

    public static function methodsOutsideCard(): array
    {
        return [['INSTANT_TRANSFER'], ['CREDIT_AUTHORIZATION'], ['FREE'], ['invalid']];
    }

    #[Test]
    #[DataProvider('invalidFields')]
    public function it_rejects_badly_formatted_card_data(string $field, mixed $value)
    {
        $this->assertContains($field, $this->errors([$field => $value] + $this->valid()));
    }

    public static function invalidFields(): array
    {
        return [
            'short number' => ['card_number', '41'],
            'number with letters' => ['card_number', '4111abcd11111111'],
            'month 13' => ['card_expiration_month', '13'],
            'month 1 digit' => ['card_expiration_month', '1'],
            'year 4 digits' => ['card_expiration_year', '2030'],
            'long holder' => ['card_cardholder_name', str_repeat('A', 27)],
            'cvv letters' => ['card_security_code', 'ab'],
            'cvv short' => ['card_security_code', '12'],
            'value zero' => ['value_paid', 0],
            'unknown brand' => ['card_brand', 'X'],
            'zero installments' => ['installments', 0],
        ];
    }

    #[Test]
    public function it_keeps_leading_zeros_in_month_and_security_code()
    {
        $this->assertSame([], $this->errors(['card_expiration_month' => '01', 'card_security_code' => '012'] + $this->valid()));
    }

    #[Test]
    public function it_requires_every_card_field()
    {
        $errors = $this->errors(['payment_method' => 'CREDIT', 'value_paid' => 100]);

        foreach (['installments', 'card_number', 'card_expiration_month', 'card_expiration_year', 'card_cardholder_name', 'card_security_code'] as $field) {
            $this->assertContains($field, $errors);
        }
    }

    private function errors(array $data): array
    {
        $request = PaymentCreateAuthorizationRequest::create('/', 'POST', $data);
        $request->setUserResolver(fn () => new User());

        // user_id e course_id consultam o banco e já têm cobertura própria
        $rules = array_diff_key($request->rules(), ['user_id' => 1, 'course_id' => 1]);

        return array_keys(Validator::make($data, $rules)->errors()->toArray());
    }

    private function valid(): array
    {
        return [
            'payment_method' => 'CREDIT',
            'value_paid' => 100,
            'installments' => 3,
            'card_number' => '4111111111111111',
            'card_expiration_month' => '12',
            'card_expiration_year' => '30',
            'card_cardholder_name' => 'Teste',
            'card_security_code' => '012',
            'md' => '3f2b8c1e-5d4a-4b7e-9c2f-1a6d8e0b4c51',
        ];
    }
}
