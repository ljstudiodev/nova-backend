<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IsSubclassOfRule implements ValidationRule
{
    public function __construct(private string $baseClass) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !is_subclass_of($value, $this->baseClass)) {
            $fail("Field :attribute must be a valid class that extends {$this->baseClass}.");
        }
    }}
