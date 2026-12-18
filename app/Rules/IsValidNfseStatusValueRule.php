<?php

namespace App\Rules;

use App\Enums\NfseStatus;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IsValidNfseStatusValueRule implements ValidationRule
{
    private NfseStatus $status;
    public function __construct(NfseStatus $status)
    {
        $this->status = $status;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== $this->status->value){
            $fail("Stats :attribute must be equal to {$this->status->value}.");
        }
    }
}
