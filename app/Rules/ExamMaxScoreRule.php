<?php

namespace App\Rules;

use App\Models\ExamQuestion;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ExamMaxScoreRule implements ValidationRule
{
    private ?int $exam_id;
    private ?int $excludeQuestionId;

    public function __construct(int $exam_id, ?int $excludeQuestionId = null)
    {
        $this->exam_id = $exam_id;
        $this->excludeQuestionId = $excludeQuestionId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->exam_id){
            return;
        }

        $questionsScore = ExamQuestion::where('exam_id', $this->exam_id)
            ->when($this->excludeQuestionId, fn ($query) => $query->where('id', '!=', $this->excludeQuestionId))
            ->sum('score');

        if (($questionsScore + $value) > 100) {
            $fail('Score must be lower or equal 100');
        }
    }
}
