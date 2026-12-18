<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\PreferenceValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferenceValidatorTest extends TestCase
{
    private PreferenceValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new PreferenceValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = PreferenceServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = PreferenceServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = PreferenceServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = PreferenceServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
