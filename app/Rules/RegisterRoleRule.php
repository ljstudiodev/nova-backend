<?php

namespace App\Rules;

use App\Enums\RoleNames;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RegisterRoleRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== RoleNames::STUDENT->value){
            $fail('Role name must be student.');
        }
    }
}
