<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\ExamQuestion\ExamQuestionUpdateRequest;
use App\Models\Exam;
use App\Models\ExamQuestion;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionUpdateRequestTest extends TestCase
{
    private function validate(array $data, int $id): \Illuminate\Contracts\Validation\Validator
    {
        $request = ExamQuestionUpdateRequest::create("/api/exam-questions/$id", 'PATCH', $data);

        $route = new Route('PATCH', 'exam-questions/{id}', []);
        $route->bind($request);
        $route->setParameter('id', $id);
        $request->setRouteResolver(fn () => $route);

        return Validator::make($request->all(), $request->rules());
    }

    #[Test]
    public function it_rejects_options_with_a_genuinely_empty_string_value()
    {
        $exam = Exam::factory()->create();
        $examQuestion = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $validator = $this->validate([
            'exam_id' => $exam->id,
            'question' => $examQuestion->question,
            'question_type' => $examQuestion->question_type->value,
            'options' => [1 => 5, 2 => 6, 3 => ''],
            'score' => 5,
        ], $examQuestion->id);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            "O valor do json não pode ser uma string vazia",
            $validator->errors()->first('options')
        );
    }
}
