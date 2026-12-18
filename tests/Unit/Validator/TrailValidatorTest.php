<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\TrailServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\TrailValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailValidatorTest extends TestCase
{
    private TrailValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TrailValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = TrailServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = TrailServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = TrailServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = TrailServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
