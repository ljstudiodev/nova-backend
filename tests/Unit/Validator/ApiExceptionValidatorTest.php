<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\ApiExceptionServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\ApiExceptionValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionValidatorTest extends TestCase
{
    private ApiExceptionValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ApiExceptionValidator();
    }

    private function assertInvalid(array $payload, string $field): void
    {
        try {
            $this->validator->validate(CrudRules::GET, ApiExceptionServiceDTO::fromArray($payload));
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
            return;
        }

        $this->fail("Esperado ValidationException para '$field'.");
    }

    #[Test]
    public function it_accepts_an_empty_payload()
    {
        $this->validator->validate(CrudRules::GET, ApiExceptionServiceDTO::fromArray([]));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_accepts_a_full_payload()
    {
        $this->validator->validate(CrudRules::GET, ApiExceptionServiceDTO::fromArray([
            'perPage' => 20,
            'orderColumn' => 'message',
            'orderDirection' => 'DESC',
            'created_at' => ['2026-01-01', '2026-12-31'],
            'updated_at' => ['2026-01-01', '2026-12-31'],
        ]));

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('perPageAccepted')]
    public function it_accepts_a_positive_integer_or_all_as_per_page(int|string $perPage)
    {
        $this->validator->validate(CrudRules::GET, ApiExceptionServiceDTO::fromArray(['perPage' => $perPage]));

        $this->addToAssertionCount(1);
    }

    public static function perPageAccepted(): array
    {
        return ['one' => [1], 'fifty' => [50], 'numeric string' => ['15'], 'all' => ['all']];
    }

    #[Test]
    #[DataProvider('perPageRejected')]
    public function it_rejects_an_invalid_per_page(int|string $perPage)
    {
        $this->assertInvalid(['perPage' => $perPage], 'perPage');
    }

    public static function perPageRejected(): array
    {
        return ['zero' => [0], 'negative' => [-5], 'text' => ['everything'], 'decimal' => ['1.5']];
    }

    #[Test]
    #[DataProvider('orderColumns')]
    public function it_accepts_every_allowed_order_column(string $column)
    {
        $this->validator->validate(CrudRules::GET, ApiExceptionServiceDTO::fromArray(['orderColumn' => $column]));

        $this->addToAssertionCount(1);
    }

    public static function orderColumns(): array
    {
        return array_map(
            fn ($c) => [$c],
            ['user_id', 'ip', 'type', 'message', 'error', 'trace', 'file', 'line', 'url', 'method', 'request']
        );
    }

    #[Test]
    public function it_rejects_an_unknown_order_column()
    {
        $this->assertInvalid(['orderColumn' => 'password'], 'orderColumn');
    }

    #[Test]
    public function it_rejects_a_date_range_with_a_single_date()
    {
        $this->assertInvalid(['created_at' => ['2026-01-01']], 'created_at');
        $this->assertInvalid(['updated_at' => ['2026-01-01']], 'updated_at');
    }

    #[Test]
    public function it_rejects_a_date_range_with_an_invalid_date()
    {
        $this->assertInvalid(['created_at' => ['2026-01-01', 'not-a-date']], 'created_at.1');
    }

    #[Test]
    public function it_rejects_a_date_range_with_more_than_two_dates()
    {
        $this->assertInvalid(['updated_at' => ['2026-01-01', '2026-02-01', '2026-03-01']], 'updated_at');
    }
}
