<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fluxo completo (request -> policy -> service -> repository), sem mocks, das regras de edicao
 * de cliente: Manager edita so o proprio cliente e nunca tenant_id/company_doc; Director nunca muda
 * tenant_id; Admin/Developer alteram tudo, exceto tenant_id (imutavel para todos).
 */
class CustomerUpdateAccessControllerTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Customer $customerA;
    private Customer $customerA2;
    private Customer $customerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();
        $this->customerA = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerA2 = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerB = Customer::factory()->create(['tenant_id' => $this->tenantB->id]);
    }

    private function makeUser(string $roleName, ?Tenant $tenant = null, ?Customer $customer = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']);
        $user = User::factory()->create([
            'tenant_id' => $tenant?->id,
            'customer_id' => $customer?->id,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    private function manager(): User
    {
        return $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
    }

    private function update(User $user, Customer $customer, array $payload)
    {
        return $this->actingAs($user)->patchJson("/api/customers/{$customer->id}", $payload, self::HEADERS);
    }

    public static function allowedFieldsPayloads(): array
    {
        return [
            'company_alias' => [['company_alias' => 'Novo Fantasia']],
            'company_name' => [['company_name' => 'Nova Razao Social']],
            'phone' => [['phone' => '11999999999']],
            'site' => [['site' => 'https://novo.example.com']],
            'state' => [['state' => 'SP']],
            'city' => [['city' => 'Campinas']],
            'zipcode' => [['zipcode' => '13000-000']],
            'address' => [['address' => 'Rua Nova, 123']],
        ];
    }

    #[Test]
    #[DataProvider('allowedFieldsPayloads')]
    public function manager_updates_allowed_fields_of_own_customer(array $payload): void
    {
        $this->update($this->manager(), $this->customerA, $payload)->assertOk();

        $this->assertDatabaseHas('customers', ['id' => $this->customerA->id] + $payload);
    }

    #[Test]
    public function manager_updates_country_of_own_customer(): void
    {
        $country = \App\Models\Country::factory()->create();

        $this->update($this->manager(), $this->customerA, ['country_id' => $country->id])->assertOk();

        $this->assertEquals($country->id, $this->customerA->refresh()->country_id);
    }

    #[Test]
    public function manager_cannot_update_other_customer_of_same_tenant(): void
    {
        $this->update($this->manager(), $this->customerA2, ['company_alias' => 'hijack'])->assertForbidden();

        $this->assertNotEquals('hijack', $this->customerA2->refresh()->company_alias);
    }

    #[Test]
    public function manager_cannot_update_customer_of_other_tenant(): void
    {
        $this->update($this->manager(), $this->customerB, ['company_alias' => 'hijack'])->assertForbidden();

        $this->assertNotEquals('hijack', $this->customerB->refresh()->company_alias);
    }

    #[Test]
    public function manager_without_customer_cannot_update_any_customer(): void
    {
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA);

        $this->update($manager, $this->customerA, ['company_alias' => 'hijack'])->assertForbidden();

        $this->assertNotEquals('hijack', $this->customerA->refresh()->company_alias);
    }

    #[Test]
    public function manager_cannot_change_tenant_of_own_customer(): void
    {
        $this->update($this->manager(), $this->customerA, ['tenant_id' => $this->tenantB->id])
            ->assertStatus(422);

        $this->assertEquals($this->tenantA->id, $this->customerA->refresh()->tenant_id);
    }

    #[Test]
    public function manager_cannot_change_company_doc_of_own_customer(): void
    {
        $original = $this->customerA->company_doc;

        $this->update($this->manager(), $this->customerA, ['company_doc' => '00.000.000/0000-00'])
            ->assertStatus(422);

        $this->assertEquals($original, $this->customerA->refresh()->company_doc);
    }

    #[Test]
    public function manager_sending_forbidden_fields_together_with_allowed_ones_updates_nothing(): void
    {
        $original = $this->customerA->company_alias;

        $this->update($this->manager(), $this->customerA, [
            'company_alias' => 'Novo Fantasia',
            'tenant_id' => $this->tenantB->id,
        ])->assertStatus(422);

        $this->assertEquals($original, $this->customerA->refresh()->company_alias);
    }

    #[Test]
    public function director_updates_company_doc_of_customer_in_own_tenant(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $this->update($director, $this->customerA, ['company_doc' => '11.111.111/0001-11'])->assertOk();

        $this->assertEquals('11.111.111/0001-11', $this->customerA->refresh()->company_doc);
    }

    #[Test]
    public function director_cannot_change_tenant_of_customer(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $this->update($director, $this->customerA, ['tenant_id' => $this->tenantB->id])->assertStatus(422);

        $this->assertEquals($this->tenantA->id, $this->customerA->refresh()->tenant_id);
    }

    #[Test]
    public function director_cannot_update_customer_of_other_tenant(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $this->update($director, $this->customerB, ['company_alias' => 'hijack'])->assertForbidden();
    }

    public static function unrestrictedRoles(): array
    {
        return [
            'admin' => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
        ];
    }

    #[Test]
    #[DataProvider('unrestrictedRoles')]
    public function admin_and_developer_update_every_editable_field_of_any_customer(string $roleName): void
    {
        $user = $this->makeUser($roleName);

        $this->update($user, $this->customerB, [
            'company_doc' => '22.222.222/0001-22',
            'company_alias' => 'Alterado',
        ])->assertOk();

        $this->assertDatabaseHas('customers', [
            'id' => $this->customerB->id,
            'tenant_id' => $this->tenantB->id,
            'company_doc' => '22.222.222/0001-22',
            'company_alias' => 'Alterado',
        ]);
    }

    #[Test]
    #[DataProvider('unrestrictedRoles')]
    public function admin_and_developer_cannot_change_tenant_of_customer(string $roleName): void
    {
        $user = $this->makeUser($roleName);

        $this->update($user, $this->customerB, ['tenant_id' => $this->tenantA->id])
            ->assertStatus(422);

        $this->assertEquals($this->tenantB->id, $this->customerB->refresh()->tenant_id);
    }

    #[Test]
    #[DataProvider('studentAndTrainer')]
    public function student_and_trainer_cannot_update_customers(string $roleName): void
    {
        $user = $this->makeUser($roleName, $this->tenantA, $this->customerA);

        $this->update($user, $this->customerA, ['company_alias' => 'hijack'])->assertForbidden();
    }

    public static function studentAndTrainer(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }
}
