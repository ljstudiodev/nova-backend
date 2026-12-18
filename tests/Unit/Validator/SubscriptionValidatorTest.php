<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\SubscriptionServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\SubscriptionValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionValidatorTest extends TestCase
{
    private SubscriptionValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new SubscriptionValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = SubscriptionServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = SubscriptionServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = SubscriptionServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = SubscriptionServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
