<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Base64ImageRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!preg_match('/^data:image\/(png|jpg|jpeg|webp);base64,/', $value)) {
            $fail('O campo :attribute não é uma imagem base64 válida.');
            return;
        }

        $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $value);
        $decoded = base64_decode($base64, strict: true);

        if ($decoded === false) {
            $fail('Field :attribute contains a invalid base64.');
            return;
        }

        $maxSizeKb = 200;
        if (strlen($decoded) > $maxSizeKb * 1024) {
            $fail("Field :attribute can not overtake {$maxSizeKb}KB.");
        }
    }
}
