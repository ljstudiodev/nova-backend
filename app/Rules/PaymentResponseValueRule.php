<?php

namespace App\Rules;

use App\Enums\Payment\PaymentMethod;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class PaymentResponseValueRule implements ValidationRule, DataAwareRule
{
    protected array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;
        return $this;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = $this->data['payment_method'] ?? null;
        $method = $method instanceof PaymentMethod ? $method->value : $method;

        if ($value > 0 && $method === PaymentMethod::FREE->value){
            $fail("Payment Method FREE must has value equal to 0.");
        }
    }
}
