<?php

namespace Tests\Feature;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UsersAuditHierarchyCommandTest extends TestCase
{
    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    #[Test]
    public function it_reports_success_when_everyone_follows_the_hierarchy(): void
    {
        $this->user(RoleNames::ADMIN->value);
        $this->user(RoleNames::DIRECTOR->value);
        $this->user(RoleNames::MANAGER->value);
        $this->user(RoleNames::STUDENT->value);

        $this->artisan('users:audit-hierarchy')
            ->expectsOutputToContain('Nenhum usuario viola')
            ->assertSuccessful();
    }

    #[Test]
    public function it_lists_violations_without_changing_anything_by_default(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = $this->user(RoleNames::ADMIN->value, ['tenant_id' => $tenant->id]);
        $orphanManager = $this->user(RoleNames::MANAGER->value);
        $orphanManager->update(['customer_id' => null]);

        $this->artisan('users:audit-hierarchy')
            ->expectsOutputToContain('Nada foi alterado')
            ->assertFailed();

        $this->assertSame($tenant->id, $admin->fresh()->tenant_id);
    }

    #[Test]
    public function it_detects_customer_from_another_tenant(): void
    {
        $manager = $this->user(RoleNames::MANAGER->value);
        $manager->update(['customer_id' => Customer::factory()->create()->id]);

        $this->artisan('users:audit-hierarchy')
            ->expectsOutputToContain('fora da regra')
            ->assertFailed();
    }

    #[Test]
    public function fix_only_clears_unambiguous_cases_after_confirmation(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $admin = $this->user(RoleNames::ADMIN->value, ['tenant_id' => $tenant->id, 'customer_id' => $customer->id]);
        $director = $this->user(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id, 'customer_id' => $customer->id]);
        $studentWithoutTenant = $this->user(RoleNames::STUDENT->value);
        $studentWithoutTenant->update(['tenant_id' => null]);

        $this->artisan('users:audit-hierarchy --fix')
            ->expectsConfirmation('Limpar os campos acima (ids: ' . $admin->id . ', ' . $director->id . ')?', 'yes')
            ->assertSuccessful();

        $this->assertNull($admin->fresh()->tenant_id);
        $this->assertNull($admin->fresh()->customer_id);
        $this->assertSame($tenant->id, $director->fresh()->tenant_id);
        $this->assertNull($director->fresh()->customer_id);
        // Falta tenant exige decisao humana: nao e alterado.
        $this->assertNull($studentWithoutTenant->fresh()->tenant_id);
    }

    #[Test]
    public function fix_reports_nothing_to_apply_when_only_manual_cases_exist(): void
    {
        $studentWithoutTenant = $this->user(RoleNames::STUDENT->value);
        $studentWithoutTenant->update(['tenant_id' => null]);

        $this->artisan('users:audit-hierarchy --fix')
            ->expectsOutputToContain('Nenhuma correcao inequivoca a aplicar')
            ->assertFailed();

        $this->assertNull($studentWithoutTenant->fresh()->tenant_id);
    }

    #[Test]
    public function it_reports_users_without_a_role_and_never_auto_fixes_them(): void
    {
        $tenant = Tenant::factory()->create();
        $withoutRole = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->assertTrue($withoutRole->getRoleNames()->isEmpty());

        $this->artisan('users:audit-hierarchy --fix')
            ->expectsOutputToContain('sem role')
            ->expectsOutputToContain('Nenhuma correcao inequivoca a aplicar')
            ->assertFailed();

        $this->assertSame($tenant->id, $withoutRole->fresh()->tenant_id);
    }

    #[Test]
    public function fix_does_nothing_when_not_confirmed(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = $this->user(RoleNames::ADMIN->value, ['tenant_id' => $tenant->id]);

        $this->artisan('users:audit-hierarchy --fix')
            ->expectsConfirmation('Limpar os campos acima (ids: ' . $admin->id . ')?', 'no')
            ->assertFailed();

        $this->assertSame($tenant->id, $admin->fresh()->tenant_id);
    }
}
