<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\Exam\ExamQuestionValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionValidatorTest extends TestCase
{
    private ExamQuestionValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ExamQuestionValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_exam_id_as_single_integer_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => 5]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_exam_id_as_array_of_integers_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_exam_id_as_non_integer_string_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => 'abc']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_exam_id_array_containing_non_integer_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_correct_answer_as_single_integer_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['correct_answer' => 5]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_correct_answer_as_array_of_integers_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['correct_answer' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_correct_answer_array_containing_non_integer_filter()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['correct_answer' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
