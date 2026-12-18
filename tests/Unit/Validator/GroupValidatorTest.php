<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\GroupServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\GroupValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GroupValidatorTest extends TestCase
{
    private GroupValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new GroupValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = GroupServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = GroupServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = GroupServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = GroupServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
