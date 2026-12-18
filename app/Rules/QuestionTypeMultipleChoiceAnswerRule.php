<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class QuestionTypeMultipleChoiceAnswerRule implements ValidationRule, DataAwareRule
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
        if (!is_array($value)) {
            $fail("Resposta precisa ser um array.");
        } else {
            $options = $this->data['options'] ?? [];
            collect($value)->each(function ($itemValue) use ($fail, $options) {
                if (!key_exists($itemValue, $options)) {
                    $fail("Answer must be a valid value on options.");
                }
            });
        }
    }
}
