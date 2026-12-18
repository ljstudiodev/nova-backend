<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

class ValidDnsDomainRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!checkdnsrr($value, 'MX') && !checkdnsrr($value, 'A')) {
            $fail('field :attribute does not have a valid DNS.');
        }
    }
}
