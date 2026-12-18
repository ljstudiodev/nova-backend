<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Contracts\User\UserServiceInterface;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Hierarquia de roles nos requests de create e update de usuario:
 * enviar uma role acima do que o usuario logado pode atribuir devolve 422.
 */
class UserRoleHierarchyControllerTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private const MESSAGE = 'User cannot set this role';

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        // withRole ja monta tenant/customer coerentes com a role (hierarquia de usuarios)
        return User::factory()->withRole($roleName)->create($attributes);
    }

    private function createPayload(string $role): array
    {
        return [
            'name' => 'New User',
            'email' => 'hierarchy@test.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'hierarchy_doc_001',
            'role' => $role,
        ];
    }

    private function mockServiceNever(string $method): void
    {
        $service = Mockery::mock(UserServiceInterface::class);
        $service->shouldNotReceive($method);
        $this->app->instance(UserServiceInterface::class, $service);
    }

    private function mockServiceOnce(string $method, User $returns): void
    {
        $service = Mockery::mock(UserServiceInterface::class);
        $service->shouldReceive($method)->once()->andReturn($returns);
        $this->app->instance(UserServiceInterface::class, $service);
    }

    // ------------------------------------------------------------------ create

    #[Test]
    public function manager_cannot_create_a_user_with_a_role_above_his_own(): void
    {
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => Customer::factory()->create()->id]);
        $this->mockServiceNever('create');

        $response = $this->actingAs($manager)->postJson('/api/users/create', $this->createPayload(RoleNames::DIRECTOR->value), self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame(self::MESSAGE, $response->json('data.message'));
    }

    #[Test]
    public function manager_cannot_create_a_user_with_his_own_role(): void
    {
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => Customer::factory()->create()->id]);
        $this->mockServiceNever('create');

        $this->actingAs($manager)
            ->postJson('/api/users/create', $this->createPayload(RoleNames::MANAGER->value), self::HEADERS)
            ->assertStatus(422);
    }

    #[Test]
    public function manager_can_create_a_user_with_a_lower_role(): void
    {
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => Customer::factory()->create()->id]);
        $this->mockServiceOnce('create', $this->userWithRole(RoleNames::STUDENT->value));

        $this->actingAs($manager)
            ->postJson('/api/users/create', $this->createPayload(RoleNames::STUDENT->value), self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function director_cannot_create_an_admin(): void
    {
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => Tenant::factory()->create()->id]);
        $this->mockServiceNever('create');

        $response = $this->actingAs($director)->postJson('/api/users/create', $this->createPayload(RoleNames::ADMIN->value), self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame(self::MESSAGE, $response->json('data.message'));
    }

    #[Test]
    public function director_can_create_a_manager(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $this->mockServiceOnce('create', $this->userWithRole(RoleNames::MANAGER->value));
        // Manager exige customer (do tenant do director)
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAs($director)
            ->postJson('/api/users/create', $this->createPayload(RoleNames::MANAGER->value) + ['customer_id' => $customer->id], self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function admin_cannot_create_a_developer(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockServiceNever('create');

        $response = $this->actingAs($admin)->postJson('/api/users/create', $this->createPayload(RoleNames::DEVELOPER->value), self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame(self::MESSAGE, $response->json('data.message'));
    }

    #[Test]
    public function admin_can_create_another_admin(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockServiceOnce('create', $this->userWithRole(RoleNames::ADMIN->value));

        $this->actingAs($admin)
            ->postJson('/api/users/create', $this->createPayload(RoleNames::ADMIN->value), self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function developer_can_create_any_role(): void
    {
        $developer = $this->userWithRole(RoleNames::DEVELOPER->value);
        $this->mockServiceOnce('create', $this->userWithRole(RoleNames::DEVELOPER->value));

        $this->actingAs($developer)
            ->postJson('/api/users/create', $this->createPayload(RoleNames::DEVELOPER->value), self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function create_with_a_nonexistent_role_returns_422_instead_of_500(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockServiceNever('create');

        $response = $this->actingAs($admin)->postJson('/api/users/create', $this->createPayload('Banana'), self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame($this->invalidFieldMessage('role'), $response->json('data.message'));
    }

    #[Test]
    public function create_requires_the_role(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockServiceNever('create');

        $payload = $this->createPayload(RoleNames::STUDENT->value);
        unset($payload['role']);

        $response = $this->actingAs($admin)->postJson('/api/users/create', $payload, self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame($this->missingRequiredField('role'), $response->json('data.message'));
    }

    // ------------------------------------------------------------------ update

    #[Test]
    public function admin_cannot_promote_a_user_to_developer(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $target = $this->userWithRole(RoleNames::STUDENT->value);
        $this->mockServiceNever('update');

        $response = $this->actingAs($admin)->patchJson("/api/users/{$target->id}", ['role' => RoleNames::DEVELOPER->value], self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame(self::MESSAGE, $response->json('data.message'));
    }

    #[Test]
    public function admin_can_change_a_user_to_a_lower_role(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $target = $this->userWithRole(RoleNames::STUDENT->value);
        $this->mockServiceOnce('update', $target);

        $this->actingAs($admin)
            ->patchJson("/api/users/{$target->id}", ['role' => RoleNames::TRAINER->value], self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function director_cannot_promote_a_user_of_his_tenant_to_director(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $tenant->id]);
        $this->mockServiceNever('update');

        $this->actingAs($director)
            ->patchJson("/api/users/{$target->id}", ['role' => RoleNames::DIRECTOR->value], self::HEADERS)
            ->assertStatus(422);
    }

    #[Test]
    public function director_can_change_a_user_of_his_tenant_to_a_lower_role(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $tenant->id]);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $this->mockServiceOnce('update', $target);

        // Promover a Manager exige customer do tenant
        $this->actingAs($director)
            ->patchJson("/api/users/{$target->id}", ['role' => RoleNames::MANAGER->value, 'customer_id' => $customer->id], self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function a_user_cannot_raise_his_own_role(): void
    {
        $student = $this->userWithRole(RoleNames::STUDENT->value);
        $this->mockServiceNever('update');

        $response = $this->actingAs($student)->patchJson("/api/users/{$student->id}", ['role' => RoleNames::ADMIN->value], self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame(self::MESSAGE, $response->json('data.message'));
    }

    #[Test]
    public function a_user_can_update_his_own_profile_sending_his_current_role(): void
    {
        $student = $this->userWithRole(RoleNames::STUDENT->value);
        $this->mockServiceOnce('update', $student);

        $this->actingAs($student)
            ->patchJson("/api/users/{$student->id}", ['name' => 'New name', 'role' => RoleNames::STUDENT->value], self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function director_can_update_his_own_profile_sending_his_current_role(): void
    {
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => Tenant::factory()->create()->id]);
        $this->mockServiceOnce('update', $director);

        $this->actingAs($director)
            ->patchJson("/api/users/{$director->id}", ['name' => 'New name', 'role' => RoleNames::DIRECTOR->value], self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function director_sending_his_own_role_for_another_user_is_denied(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $tenant->id]);
        $this->mockServiceNever('update');

        $response = $this->actingAs($director)
            ->patchJson("/api/users/{$target->id}", ['role' => RoleNames::DIRECTOR->value], self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame(self::MESSAGE, $response->json('data.message'));
    }

    #[Test]
    public function director_can_show_himself(): void
    {
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => Tenant::factory()->create()->id]);

        $this->actingAs($director)->getJson("/api/users/{$director->id}", self::HEADERS)->assertSuccessful();
    }

    #[Test]
    public function an_admin_cannot_raise_himself_to_developer(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $this->mockServiceNever('update');

        $this->actingAs($admin)
            ->patchJson("/api/users/{$admin->id}", ['role' => RoleNames::DEVELOPER->value], self::HEADERS)
            ->assertStatus(422);
    }

    #[Test]
    public function update_without_role_does_not_run_the_hierarchy_check(): void
    {
        $student = $this->userWithRole(RoleNames::STUDENT->value);
        $this->mockServiceOnce('update', $student);

        $this->actingAs($student)
            ->patchJson("/api/users/{$student->id}", ['name' => 'Only the name'], self::HEADERS)
            ->assertSuccessful();
    }

    #[Test]
    public function update_with_a_nonexistent_role_returns_422_instead_of_500(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $target = $this->userWithRole(RoleNames::STUDENT->value);
        $this->mockServiceNever('update');

        $response = $this->actingAs($admin)->patchJson("/api/users/{$target->id}", ['role' => 'Banana'], self::HEADERS);

        $response->assertStatus(422);
        $this->assertSame($this->invalidFieldMessage('role'), $response->json('data.message'));
    }

    #[Test]
    public function director_cannot_update_a_user_with_equal_or_higher_role_even_without_sending_role(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $peer = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $this->mockServiceNever('update');

        $this->actingAs($director)
            ->patchJson("/api/users/{$peer->id}", ['name' => 'Changed'], self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function manager_cannot_show_a_peer_with_the_same_role(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);
        $peer = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);

        $this->actingAs($manager)->getJson("/api/users/{$peer->id}", self::HEADERS)->assertForbidden();
    }
}
