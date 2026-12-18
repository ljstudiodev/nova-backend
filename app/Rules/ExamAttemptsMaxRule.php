<?php

namespace App\Rules;

use App\Enums\OrderDirection;
use App\Models\Exam;
use App\Models\ExamAttempt;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class ExamAttemptsMaxRule implements ValidationRule, DataAwareRule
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
        $examId = $this->data['exam_id'] ?? ExamAttempt::find($this->data['id'] ?? null)?->exam_id;

        $maxAttempts = $examId ? Exam::find($examId)?->max_attempts : null;
        $lastAttemptNumber = $examId
            ? ExamAttempt::where('exam_id', $examId)
                ->where('user_id', $this->data['user_id'] ?? null)
                ->orderBy('id', OrderDirection::DESC->value)
                ->first()?->attempt_number + 1
            : 1;

        if ($maxAttempts !== null && $lastAttemptNumber > $maxAttempts) {
            $fail("Maximum number of attempts reached");
        }
    }
}
