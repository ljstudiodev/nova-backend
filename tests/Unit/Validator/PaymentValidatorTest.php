<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\PaymentServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\Payment\PaymentValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentValidatorTest extends TestCase
{
    private PaymentValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new PaymentValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = PaymentServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = PaymentServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = PaymentServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = PaymentServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    #[DataProvider('valuePaidCases')]
    public function it_validates_value_paid_filter(mixed $value, bool $passes)
    {
        $dto = PaymentServiceDTO::fromArray(["value_paid" => $value]);

        if (! $passes) {
            $this->expectException(ValidationException::class);
        }

        $this->validator->validate(CrudRules::GET, $dto);
        $this->addToAssertionCount(1);
    }

    public static function valuePaidCases(): array
    {
        return [
            "integer" => [100, true],
            "range" => [[100, 500], true],
            "bad range" => [[100, "x"], false],
        ];
    }
}
