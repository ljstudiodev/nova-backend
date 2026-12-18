<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\LessonServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\LessonValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonValidatorTest extends TestCase
{
    private LessonValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new LessonValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = LessonServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = LessonServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = LessonServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = LessonServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
