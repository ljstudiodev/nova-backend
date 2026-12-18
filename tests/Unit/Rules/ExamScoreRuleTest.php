<?php

namespace Tests\Unit\Rules;

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Rules\ExamMaxScoreRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamScoreRuleTest extends TestCase
{
    private function getErrors(int $examId, mixed $value, ?int $excludeQuestionId = null): array
    {
        $errors = [];
        (new ExamMaxScoreRule($examId, $excludeQuestionId))->validate('score', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_when_exam_has_no_questions_and_value_is_within_range()
    {
        $exam = Exam::factory()->create();

        $this->assertEmpty($this->getErrors($exam->id, 50));
    }

    #[Test]
    public function it_passes_when_sum_equals_exactly_100()
    {
        $exam = Exam::factory()->create();
        ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 60]);

        $this->assertEmpty($this->getErrors($exam->id, 40));
    }

    #[Test]
    public function it_fails_when_sum_exceeds_100()
    {
        $exam = Exam::factory()->create();
        ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 60]);

        $errors = $this->getErrors($exam->id, 41);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Score must be lower or equal 100', $errors[0]);
    }

    #[Test]
    public function it_sums_scores_across_multiple_existing_questions()
    {
        $exam = Exam::factory()->create();
        ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 30]);
        ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 30]);

        $errors = $this->getErrors($exam->id, 41);

        $this->assertNotEmpty($errors);
    }

    #[Test]
    public function it_ignores_questions_from_other_exams()
    {
        $exam = Exam::factory()->create();
        $otherExam = Exam::factory()->create();
        ExamQuestion::factory()->create(['exam_id' => $otherExam->id, 'score' => 90]);

        $this->assertEmpty($this->getErrors($exam->id, 50));
    }

    #[Test]
    public function it_excludes_the_question_being_updated_from_the_sum()
    {
        $exam = Exam::factory()->create();
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 60]);

        // Without excluding the question itself, 60 (its own stored score) + 60 (new value) would be 120.
        $this->assertEmpty($this->getErrors($exam->id, 60, $question->id));
    }

    #[Test]
    public function it_still_fails_when_other_questions_plus_the_new_value_exceed_100_even_with_exclusion()
    {
        $exam = Exam::factory()->create();
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 10]);
        ExamQuestion::factory()->create(['exam_id' => $exam->id, 'score' => 95]);

        $errors = $this->getErrors($exam->id, 10, $question->id);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Score must be lower or equal 100', $errors[0]);
    }
}
