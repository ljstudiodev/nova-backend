<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Contracts\User\UserServiceInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Hierarquia tenant_id/customer_id x role no create e no update de usuario:
 *
 * | Role      | tenant_id | customer_id |
 * |-----------|-----------|-------------|
 * | Developer | sem regra | sem regra   |
 * | Admin     | nunca     | nunca       |
 * | Director  | sempre    | nunca       |
 * | Manager   | sempre    | sempre      |
 * | Trainer   | sempre    | opcional    |
 * | Student   | sempre    | opcional    |
 *
 * Alem disso, o customer informado precisa pertencer ao tenant do usuario.
 * No update o tenant_id e imutavel (prohibited para todos) e a role muda livremente: o customer_id
 * e validado contra o tenant JA guardado.
 * O ator e sempre Developer (nao esta sujeito aos filtros de escopo); o foco aqui e a combinacao final.
 */
class UserTenantCustomerHierarchyControllerTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private Tenant $tenant;
    private Customer $customer;
    private Tenant $otherTenant;
    private Customer $otherCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->otherTenant = Tenant::factory()->create();
        $this->customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->otherCustomer = Customer::factory()->create(['tenant_id' => $this->otherTenant->id]);
    }

    private function mockService(string $method, bool $shouldBeCalled): void
    {
        $service = Mockery::mock(UserServiceInterface::class);

        if ($shouldBeCalled) {
            $service->shouldReceive($method)->once()->andReturn(User::factory()->create());
        } else {
            $service->shouldNotReceive($method);
        }

        $this->app->instance(UserServiceInterface::class, $service);
    }

    private function createPayload(string $role, array $scope): array
    {
        return [
            'name' => 'New User',
            'email' => 'hierarchy@test.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'hierarchy_doc_001',
            'role' => $role,
        ] + $scope;
    }

    private function create(string $role, array $scope)
    {
        return $this->actingAs($this->authenticatedUser())
            ->postJson('/api/users/create', $this->createPayload($role, $scope), self::HEADERS);
    }

    private function update(User $target, array $payload)
    {
        return $this->actingAs($this->authenticatedUser())
            ->patchJson("/api/users/{$target->id}", $payload, self::HEADERS);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        return User::factory()->withRole($role)->create($attributes);
    }

    // ------------------------------------------------------------------ create: combinacoes

    public static function validCreateCombinations(): array
    {
        return [
            'developer sem nada' => [RoleNames::DEVELOPER->value, []],
            'developer com tenant e customer' => [RoleNames::DEVELOPER->value, ['tenant', 'customer']],
            'admin sem nada' => [RoleNames::ADMIN->value, []],
            'director com tenant' => [RoleNames::DIRECTOR->value, ['tenant']],
            'manager com tenant e customer' => [RoleNames::MANAGER->value, ['tenant', 'customer']],
            'trainer com tenant' => [RoleNames::TRAINER->value, ['tenant']],
            'trainer com tenant e customer' => [RoleNames::TRAINER->value, ['tenant', 'customer']],
            'student com tenant' => [RoleNames::STUDENT->value, ['tenant']],
            'student com tenant e customer' => [RoleNames::STUDENT->value, ['tenant', 'customer']],
        ];
    }

    public static function invalidCreateCombinations(): array
    {
        return [
            'admin com tenant' => [RoleNames::ADMIN->value, ['tenant'], 'tenant_id'],
            'admin com customer' => [RoleNames::ADMIN->value, ['customer'], 'customer_id'],
            'director sem tenant' => [RoleNames::DIRECTOR->value, [], 'tenant_id'],
            'director com customer' => [RoleNames::DIRECTOR->value, ['tenant', 'customer'], 'customer_id'],
            'manager sem customer' => [RoleNames::MANAGER->value, ['tenant'], 'customer_id'],
            'manager sem tenant' => [RoleNames::MANAGER->value, ['customer'], 'tenant_id'],
            'manager sem nada' => [RoleNames::MANAGER->value, [], 'customer_id'],
            'trainer sem tenant' => [RoleNames::TRAINER->value, [], 'tenant_id'],
            'student sem tenant' => [RoleNames::STUDENT->value, [], 'tenant_id'],
            'student com customer e sem tenant' => [RoleNames::STUDENT->value, ['customer'], 'tenant_id'],
        ];
    }

    private function resolveScope(array $keys): array
    {
        $scope = [];

        if (in_array('tenant', $keys, true)) {
            $scope['tenant_id'] = $this->tenant->id;
        }

        if (in_array('customer', $keys, true)) {
            $scope['customer_id'] = $this->customer->id;
        }

        return $scope;
    }

    #[Test]
    #[DataProvider('validCreateCombinations')]
    public function create_accepts_valid_combination(string $role, array $keys): void
    {
        $this->mockService('create', true);

        $this->create($role, $this->resolveScope($keys))->assertSuccessful();
    }

    #[Test]
    #[DataProvider('invalidCreateCombinations')]
    public function create_rejects_invalid_combination(string $role, array $keys, string $field): void
    {
        $this->mockService('create', false);

        $response = $this->create($role, $this->resolveScope($keys));

        $response->assertStatus(422);
        // Case-insensitive: sem tenant, a CustomerHierarchyRule tambem falha ("...no tenant to match the customer")
        // e, por vir primeiro, pode ser a mensagem reportada no lugar da do tenant.
        $this->assertStringContainsStringIgnoringCase($field === 'tenant_id' ? 'tenant' : 'customer', $response->json('data.message'));
    }

    #[Test]
    public function create_accepts_explicit_null_for_optional_customer(): void
    {
        $this->mockService('create', true);

        $this->create(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id, 'customer_id' => null])
            ->assertSuccessful();
    }

    #[Test]
    public function create_rejects_customer_from_another_tenant(): void
    {
        $this->mockService('create', false);

        foreach ([RoleNames::MANAGER->value, RoleNames::TRAINER->value, RoleNames::STUDENT->value] as $role) {
            $this->create($role, ['tenant_id' => $this->tenant->id, 'customer_id' => $this->otherCustomer->id])
                ->assertStatus(422);
        }
    }

    #[Test]
    public function create_rejects_non_integer_ids(): void
    {
        $this->mockService('create', false);

        $this->create(RoleNames::STUDENT->value, ['tenant_id' => 'abc'])->assertStatus(422);
    }

    // ------------------------------------------------------------------ update: estado final

    #[Test]
    public function update_rejects_promoting_student_with_customer_to_director_without_clearing_customer(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, [
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);
        $this->mockService('update', false);

        $this->update($target, ['role' => RoleNames::DIRECTOR->value])->assertStatus(422);
    }

    #[Test]
    public function update_accepts_promoting_student_with_customer_to_director_clearing_customer(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, [
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);
        $this->mockService('update', true);

        $this->update($target, ['role' => RoleNames::DIRECTOR->value, 'customer_id' => null])->assertSuccessful();
    }

    #[Test]
    public function update_accepts_changing_to_admin_keeping_stored_tenant(): void
    {
        // Tenant imutavel e role livre: a troca de role nao e comparada com o tenant guardado.
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', true);

        $this->update($target, ['role' => RoleNames::ADMIN->value])->assertSuccessful();
    }

    #[Test]
    public function update_accepts_changing_from_admin_to_director_without_tenant(): void
    {
        $target = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockService('update', true);

        $this->update($target, ['role' => RoleNames::DIRECTOR->value])->assertSuccessful();
    }

    #[Test]
    public function update_rejects_changing_to_manager_without_customer(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', false);

        $this->update($target, ['role' => RoleNames::MANAGER->value])->assertStatus(422);
    }

    #[Test]
    public function update_accepts_changing_to_manager_with_customer_of_the_stored_tenant(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', true);

        $this->update($target, ['role' => RoleNames::MANAGER->value, 'customer_id' => $this->customer->id])
            ->assertSuccessful();
    }

    #[Test]
    public function update_rejects_customer_from_another_tenant_than_the_stored_one(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', false);

        $this->update($target, ['customer_id' => $this->otherCustomer->id])->assertStatus(422);
    }

    #[Test]
    public function update_prohibits_tenant_change_even_for_developer(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', false);

        $response = $this->update($target, ['tenant_id' => $this->otherTenant->id]);

        $response->assertStatus(422);
        $this->assertEquals($this->missingFieldMessage('tenant_id'), $response->json('data.message'));
    }

    #[Test]
    public function update_prohibits_tenant_change_for_user_with_customer(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, [
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);
        $this->mockService('update', false);

        $this->update($target, ['tenant_id' => $this->otherTenant->id])->assertStatus(422);
    }

    #[Test]
    public function update_prohibits_sending_the_same_tenant_again(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', false);

        $this->update($target, ['tenant_id' => $this->tenant->id])->assertStatus(422);
    }

    #[Test]
    public function update_rejects_customer_for_user_without_tenant(): void
    {
        // Ex.: Admin promovido a Manager fica sem tenant, e sem tenant nao ha customer coerente.
        $target = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockService('update', false);

        $this->update($target, ['role' => RoleNames::MANAGER->value, 'customer_id' => $this->customer->id])
            ->assertStatus(422);
    }

    #[Test]
    public function update_rejects_clearing_customer_of_a_manager(): void
    {
        $target = $this->userWithRole(RoleNames::MANAGER->value, [
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);
        $this->mockService('update', false);

        $this->update($target, ['customer_id' => null])->assertStatus(422);
    }

    #[Test]
    public function update_does_not_revalidate_hierarchy_when_payload_does_not_touch_it(): void
    {
        // Usuario legado fora da regra (Admin com tenant): editar so o nome nao pode quebrar.
        $target = $this->userWithRole(RoleNames::ADMIN->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', true);

        $this->update($target, ['name' => 'Only the name'])->assertSuccessful();
    }

    #[Test]
    public function update_accepts_valid_role_change_between_roles_without_scope_change(): void
    {
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $this->tenant->id]);
        $this->mockService('update', true);

        $this->update($target, ['role' => RoleNames::TRAINER->value])->assertSuccessful();
    }
}
