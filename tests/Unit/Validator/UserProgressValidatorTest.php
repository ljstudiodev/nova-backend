<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\User\UserProgressServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\User\UserProgressValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressValidatorTest extends TestCase
{
    private UserProgressValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UserProgressValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = UserProgressServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = UserProgressServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = UserProgressServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = UserProgressServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
