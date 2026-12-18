<?php

namespace Tests\Unit\Rules;

use App\Models\ExamQuestion;
use App\Rules\CheckIfValueIsNotChangedRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CheckIfValueIsNotChangedRuleTest extends TestCase
{
    private function getErrors(int $id, mixed $value): array
    {
        $errors = [];
        (new CheckIfValueIsNotChangedRule($id))->validate('exam_id', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_when_value_is_null()
    {
        $exam_question = ExamQuestion::factory()->create();

        $this->assertEmpty($this->getErrors($exam_question->id, null));
    }

    #[Test]
    public function it_passes_when_value_is_falsy_zero()
    {
        $exam_question = ExamQuestion::factory()->create();

        $this->assertEmpty($this->getErrors($exam_question->id, 0));
    }

    #[Test]
    public function it_passes_when_value_matches_the_stored_exam_id()
    {
        $exam_question = ExamQuestion::factory()->create();

        $this->assertEmpty($this->getErrors($exam_question->id, $exam_question->exam_id));
    }

    #[Test]
    public function it_fails_when_value_differs_from_the_stored_exam_id()
    {
        $exam_question = ExamQuestion::factory()->create();

        $errors = $this->getErrors($exam_question->id, $exam_question->exam_id + 1);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Exam id cannot be changed', $errors[0]);
    }

    #[Test]
    public function it_throws_when_the_referenced_exam_question_does_not_exist()
    {
        $this->expectException(\ErrorException::class);

        $this->getErrors(999999, 1);
    }
}
