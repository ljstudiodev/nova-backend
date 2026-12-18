<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IsInstanceOfRule implements ValidationRule
{
    public function __construct(private string $class) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!($value instanceof $this->class)) {
            $fail("Field :attribute must be an instance of {$this->class}.");
        }
    }
}
