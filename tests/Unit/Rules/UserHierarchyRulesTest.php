<?php

namespace Tests\Unit\Rules;

use App\Enums\RoleNames;
use App\Rules\CustomerHierarchyRule;
use App\Rules\TenantHierarchyRule;
use App\Rules\UserHierarchyRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ramos de protecao das regras de hierarquia que o teste de controller nao exercita:
 * valor nao inteiro e ausencia de role (create sem usuario salvo).
 */
class UserHierarchyRulesTest extends TestCase
{
    /**
     * @return array<int, string> mensagens de falha
     */
    private function failures(UserHierarchyRule $rule, string $attribute, array $data): array
    {
        $failures = [];

        $rule->setData($data)->validate($attribute, $data[$attribute] ?? null, function (string $message) use (&$failures) {
            $failures[] = $message;
        });

        return $failures;
    }

    #[Test]
    public function customer_rule_rejects_a_non_integer_customer_id(): void
    {
        $failures = $this->failures(new CustomerHierarchyRule(), 'customer_id', [
            'role' => RoleNames::MANAGER->value,
            'tenant_id' => 1,
            'customer_id' => 'abc',
        ]);

        $this->assertSame(['Customer id is not an integer.'], $failures);
    }

    #[Test]
    public function customer_rule_does_nothing_when_there_is_no_role_to_validate(): void
    {
        $failures = $this->failures(new CustomerHierarchyRule(), 'customer_id', [
            'tenant_id' => 1,
            'customer_id' => 1,
        ]);

        $this->assertSame([], $failures);
    }

    #[Test]
    public function tenant_rule_rejects_a_non_integer_tenant_id(): void
    {
        $failures = $this->failures(new TenantHierarchyRule(), 'tenant_id', [
            'role' => RoleNames::DIRECTOR->value,
            'tenant_id' => 'abc',
        ]);

        $this->assertSame(['Tenant id is not an integer.'], $failures);
    }

    #[Test]
    public function tenant_rule_does_nothing_when_there_is_no_role_to_validate(): void
    {
        $failures = $this->failures(new TenantHierarchyRule(), 'tenant_id', [
            'tenant_id' => 1,
        ]);

        $this->assertSame([], $failures);
    }
}
