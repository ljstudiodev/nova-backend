<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\ExamQuestion\ExamQuestionCreateRequest;
use App\Models\Exam;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionCreateRequestTest extends TestCase
{
    private function validate(array $data): \Illuminate\Contracts\Validation\Validator
    {
        $request = ExamQuestionCreateRequest::create('/api/exam-questions/create', 'POST', $data);

        return Validator::make($request->all(), $request->rules());
    }

    #[Test]
    public function it_rejects_options_with_a_genuinely_empty_string_value()
    {
        $exam = Exam::factory()->create();

        $validator = $this->validate([
            'exam_id' => $exam->id,
            'options' => [1 => 5, 2 => 6, 3 => ''],
            'score' => 5,
        ]);

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            "O valor do json não pode ser uma string vazia",
            $validator->errors()->first('options')
        );
    }
}
