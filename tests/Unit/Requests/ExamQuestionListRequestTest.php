<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\ExamQuestion\ExamQuestionListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $validator = Validator::make([], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_exam_id_as_single_integer()
    {
        $validator = Validator::make(['exam_id' => 5], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_exam_id_as_array_of_integers()
    {
        $validator = Validator::make(['exam_id' => [1, 2, 3]], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_exam_id_when_omitted()
    {
        $validator = Validator::make([], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_exam_id_as_non_integer_string()
    {
        $validator = Validator::make(['exam_id' => 'abc'], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_exam_id_array_containing_non_integer()
    {
        $validator = Validator::make(['exam_id' => [1, 'abc']], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_correct_answer_as_single_integer()
    {
        $validator = Validator::make(['correct_answer' => 5], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_correct_answer_as_array_of_integers()
    {
        $validator = Validator::make(['correct_answer' => [1, 2, 3]], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_correct_answer_when_omitted()
    {
        $validator = Validator::make([], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_correct_answer_as_non_integer_string()
    {
        $validator = Validator::make(['correct_answer' => 'abc'], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_correct_answer_array_containing_non_integer()
    {
        $validator = Validator::make(['correct_answer' => [1, 'abc']], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_options_as_valid_array()
    {
        $validator = Validator::make(['options' => [1 => 'opt 1', 2 => 'opt 2']], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_options_when_omitted()
    {
        $validator = Validator::make([], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_options_with_non_integer_index()
    {
        $validator = Validator::make(['options' => ['abc' => 'opt 1']], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            "O índice do json não é um inteiro válido.",
            $validator->errors()->first('options')
        );
    }

    #[Test]
    public function it_rejects_options_with_null_value()
    {
        $validator = Validator::make(['options' => [1 => null]], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            "O valor do json não pode ser null",
            $validator->errors()->first('options')
        );
    }

    #[Test]
    public function it_rejects_options_with_empty_string_value()
    {
        $validator = Validator::make(['options' => [1 => '']], (new ExamQuestionListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            "O valor do json não pode ser uma string vazia",
            $validator->errors()->first('options')
        );
    }
}
