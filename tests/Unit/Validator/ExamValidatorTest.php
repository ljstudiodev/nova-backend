<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Exam\ExamServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\Exam\ExamValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamValidatorTest extends TestCase
{
    private ExamValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ExamValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = ExamServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = ExamServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = ExamServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = ExamServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
