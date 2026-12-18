<?php

namespace Tests\Unit\Rules;

use App\Models\Customer;
use App\Models\Tenant;
use App\Rules\CustomerBelongsToTenantRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerBelongsToTenantRuleTest extends TestCase
{
    private const MESSAGE = 'The customer does not belong to the informed tenant.';

    public static function ignoredValues(): array
    {
        return [
            'nulo' => [null],
            'vazio' => [''],
            'nao inteiro' => ['abc'],
            'array' => [[1]],
            'customer inexistente' => [999999],
        ];
    }

    /** Tipo e existencia do customer ficam por conta das outras regras do campo. */
    #[Test]
    #[DataProvider('ignoredValues')]
    public function it_ignores_values_that_are_not_an_existing_customer(mixed $value): void
    {
        $this->assertSame([], $this->failures($value, Tenant::factory()->create()->id));
    }

    #[Test]
    public function it_passes_when_the_customer_belongs_to_the_tenant(): void
    {
        $customer = Customer::factory()->create();

        $this->assertSame([], $this->failures($customer->id, $customer->tenant_id));
        // Valores vindos de formulario chegam como string
        $this->assertSame([], $this->failures((string) $customer->id, (string) $customer->tenant_id));
    }

    #[Test]
    public function it_fails_when_the_customer_belongs_to_another_tenant(): void
    {
        $customer = Customer::factory()->create();

        $this->assertSame([self::MESSAGE], $this->failures($customer->id, Tenant::factory()->create()->id));
    }

    #[Test]
    public function it_fails_when_no_tenant_is_informed(): void
    {
        $customer = Customer::factory()->create();

        $this->assertSame([self::MESSAGE], $this->failures($customer->id, null));
    }

    #[Test]
    public function it_also_checks_a_soft_deleted_customer(): void
    {
        $customer = Customer::factory()->create();
        $customer->delete();

        $this->assertSame([self::MESSAGE], $this->failures($customer->id, Tenant::factory()->create()->id));
    }

    private function failures(mixed $value, mixed $tenantId): array
    {
        $failures = [];

        (new CustomerBelongsToTenantRule($tenantId))->validate(
            'customer_id',
            $value,
            function (string $message) use (&$failures) {
                $failures[] = $message;
            }
        );

        return $failures;
    }
}
