<?php

namespace App\Rules;

use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\DataAwareRule;

class ExamAttemptAnswersMatchQuestionsRule implements ValidationRule, DataAwareRule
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
        if (!is_array($value)){
            return;
        }

        $examId = $this->data['exam_id'] ?? ExamAttempt::find($this->data['id'] ?? null)?->exam_id;

        if (!$examId) {
            return;
        }

        $validQuestionIds = ExamQuestion::where('exam_id', $examId)->pluck('id')->all();

        foreach (array_keys($value) as $questionId) {
            if (!in_array((int) $questionId, $validQuestionIds, true)) {
                $fail("The questions informed on index '{$questionId}' does not belongs to this exam.");
            }
        }
    }
}
