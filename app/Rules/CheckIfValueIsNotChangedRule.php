<?php

namespace App\Rules;

use App\Models\ExamQuestion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CheckIfValueIsNotChangedRule implements ValidationRule
{
    private int $id;
    public function __construct(int $id){
        $this->id = $id;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value){
            return;
        }

        if (ExamQuestion::find($this->id)->exam_id !== $value){
            $fail("Exam id cannot be changed");
        }
    }
}
