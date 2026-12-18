<?php

namespace Tests\Unit\Validator;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Models\User;
use App\Models\ExamQuestion;
use App\Models\Exam;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\Exam\ExamAttemptValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptValidatorTest extends TestCase
{
    private ExamAttemptValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ExamAttemptValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = ExamAttemptServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = ExamAttemptServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = ExamAttemptServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = ExamAttemptServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    private function answersDto(CrudRules $method, array|string $answers): ExamAttemptServiceDTO
    {
        $exam = Exam::factory()->create(['max_attempts' => 100]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $answers = is_string($answers) ? $answers : json_encode($this->withQuestionId($answers, $question->id));

        $data = ['answers' => $answers];
        if ($method === CrudRules::CREATE) {
            $data += [
                'user_id' => User::factory()->create()->id,
                'exam_id' => $exam->id,
                'started_at' => now()->toDateTimeString(),
            ];
        }

        return ExamAttemptServiceDTO::fromArray($data);
    }

    private function withQuestionId(array $answers, int $questionId): array
    {
        // O placeholder '#' é trocado pelo id real da questão criada no teste.
        $mapped = [];
        foreach ($answers as $key => $value) {
            $mapped[$key === '#' ? $questionId : $key] = $value;
        }
        return $mapped;
    }

    public static function answersMethods(): array
    {
        return [
            'create' => [CrudRules::CREATE],
            'update' => [CrudRules::UPDATE],
        ];
    }

    #[Test]
    #[DataProvider('answersMethods')]
    public function it_accepts_the_first_alternative_zero_inside_an_array_answer(CrudRules $method)
    {
        $this->validator->validate($method, $this->answersDto($method, ['#' => [0]]));

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('answersMethods')]
    public function it_accepts_zero_together_with_other_alternatives(CrudRules $method)
    {
        $this->validator->validate($method, $this->answersDto($method, ['#' => [0, 2]]));

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('answersMethods')]
    public function it_accepts_a_scalar_zero_answer(CrudRules $method)
    {
        $this->validator->validate($method, $this->answersDto($method, ['#' => 0]));

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('answersMethods')]
    public function it_accepts_a_valid_integer_question_index(CrudRules $method)
    {
        $this->validator->validate($method, $this->answersDto($method, ['#' => [1]]));

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('answersMethods')]
    public function it_rejects_a_non_integer_question_index(CrudRules $method)
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('O índice do json não é um inteiro válido.');

        $this->validator->validate($method, $this->answersDto($method, ['abc' => [0]]));
    }

    #[Test]
    #[DataProvider('answersMethods')]
    public function it_rejects_a_non_integer_alternative_even_when_zero_is_present(CrudRules $method)
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('O valor do json precisa ser um inteiro válido.');

        $this->validator->validate($method, $this->answersDto($method, ['#' => [0, 'tree']]));
    }
}
