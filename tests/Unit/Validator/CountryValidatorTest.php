<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\CountryServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\CountryValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CountryValidatorTest extends TestCase
{
    private CountryValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CountryValidator();
    }

    #[Test]
    public function it_accepts_empty_filters()
    {
        $this->validator->validate(CrudRules::GET, CountryServiceDTO::fromArray([]));

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_all_valid_filters()
    {
        $dto = CountryServiceDTO::fromArray([
            'name' => 'Bra',
            'perPage' => 20,
            'orderColumn' => 'name',
            'orderDirection' => 'DESC',
            'created_at' => ['2025-01-01', '2025-01-31'],
            'updated_at' => ['2025-01-01', '2025-01-31'],
        ]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('validPerPage')]
    public function it_accepts_valid_per_page(int|string $perPage)
    {
        $this->validator->validate(CrudRules::GET, CountryServiceDTO::fromArray(['perPage' => $perPage]));

        $this->assertTrue(true);
    }

    public static function validPerPage(): array
    {
        return [
            'all' => ['all'],
            'integer' => [15],
            'numeric string' => ['15'],
        ];
    }

    #[Test]
    #[DataProvider('invalidPerPage')]
    public function it_rejects_invalid_per_page(int|string $perPage)
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate(CrudRules::GET, CountryServiceDTO::fromArray(['perPage' => $perPage]));
    }

    public static function invalidPerPage(): array
    {
        return [
            'zero' => [0],
            'negative' => [-5],
            'text' => ['abc'],
        ];
    }

    #[Test]
    public function it_rejects_invalid_order_column()
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate(CrudRules::GET, CountryServiceDTO::fromArray(['orderColumn' => 'id']));
    }
}
