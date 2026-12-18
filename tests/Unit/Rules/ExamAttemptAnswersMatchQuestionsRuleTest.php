<?php

namespace Tests\Unit\Rules;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Rules\ExamAttemptAnswersMatchQuestionsRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptAnswersMatchQuestionsRuleTest extends TestCase
{
    private function getErrors(array $data, mixed $value): array
    {
        $errors = [];
        (new ExamAttemptAnswersMatchQuestionsRule())
            ->setData($data)
            ->validate('answers', $value, function ($msg) use (&$errors) {
                $errors[] = $msg;
            });
        return $errors;
    }

    #[Test]
    public function it_passes_when_all_answer_keys_belong_to_the_exam()
    {
        $exam = Exam::factory()->create();
        $question1 = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $question2 = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $errors = $this->getErrors(
            ['exam_id' => $exam->id],
            [$question1->id => [1], $question2->id => [2]]
        );

        $this->assertEmpty($errors);
    }

    #[Test]
    public function it_fails_when_an_answer_key_does_not_belong_to_any_question()
    {
        $exam = Exam::factory()->create();
        ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $errors = $this->getErrors(
            ['exam_id' => $exam->id],
            [999999 => [1]]
        );

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('does not belongs to this exam', $errors[0]);
    }

    #[Test]
    public function it_fails_when_an_answer_key_belongs_to_a_question_of_another_exam()
    {
        $exam = Exam::factory()->create();
        $otherExam = Exam::factory()->create();
        $questionFromOtherExam = ExamQuestion::factory()->create(['exam_id' => $otherExam->id]);

        $errors = $this->getErrors(
            ['exam_id' => $exam->id],
            [$questionFromOtherExam->id => [1]]
        );

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('does not belongs to this exam', $errors[0]);
    }

    #[Test]
    public function it_passes_when_value_is_not_an_array()
    {
        $exam = Exam::factory()->create();

        $errors = $this->getErrors(['exam_id' => $exam->id], 'not-an-array');

        $this->assertEmpty($errors);
    }

    #[Test]
    public function it_resolves_exam_id_from_the_existing_exam_attempt_when_not_in_data()
    {
        $exam = Exam::factory()->create();
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $examAttempt = ExamAttempt::factory()->create(['exam_id' => $exam->id]);

        $errors = $this->getErrors(
            ['id' => $examAttempt->id],
            [$question->id => [1]]
        );

        $this->assertEmpty($errors);
    }

    #[Test]
    public function it_fails_using_exam_id_resolved_from_the_existing_exam_attempt()
    {
        $exam = Exam::factory()->create();
        $examAttempt = ExamAttempt::factory()->create(['exam_id' => $exam->id]);

        $errors = $this->getErrors(
            ['id' => $examAttempt->id],
            [999999 => [1]]
        );

        $this->assertNotEmpty($errors);
    }

    #[Test]
    public function it_passes_when_exam_id_cannot_be_resolved()
    {
        $errors = $this->getErrors([], [1 => [1]]);

        $this->assertEmpty($errors);
    }
}
