<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserPolicyProfileTest extends TestCase
{
    private UserPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new UserPolicy();
    }

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']));

        return $user;
    }

    #[Test]
    #[DataProvider('unrestrictedRoles')]
    public function developer_and_admin_can_view_profile_any_user(string $role): void
    {
        $viewer = $this->userWithRole($role);
        $target = $this->userWithRole(RoleNames::STUDENT->value, [
            'tenant_id' => Tenant::factory()->create()->id,
            'customer_id' => Customer::factory()->create()->id,
        ]);

        $this->assertTrue($this->policy->profile($viewer, $target));
    }

    public static function unrestrictedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin' => [RoleNames::ADMIN->value],
        ];
    }

    #[Test]
    #[DataProvider('scopedByExactMatchRoles')]
    public function student_and_trainer_can_view_profile_only_same_tenant_and_customer(string $role): void
    {
        $customer = Customer::factory()->create();
        $viewer = $this->userWithRole($role, ['tenant_id' => $customer->tenant_id, 'customer_id' => $customer->id]);
        $sameScope = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $customer->tenant_id, 'customer_id' => $customer->id]);

        $this->assertTrue($this->policy->profile($viewer, $sameScope));
    }

    #[Test]
    #[DataProvider('scopedByExactMatchRoles')]
    public function student_and_trainer_cannot_view_profile_user_from_other_customer(string $role): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create(['tenant_id' => $customer->tenant_id]);
        $viewer = $this->userWithRole($role, ['tenant_id' => $customer->tenant_id, 'customer_id' => $customer->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $other->tenant_id, 'customer_id' => $other->id]);

        $this->assertFalse($this->policy->profile($viewer, $target));
    }

    #[Test]
    #[DataProvider('scopedByExactMatchRoles')]
    public function student_and_trainer_cannot_view_profile_user_from_other_tenant(string $role): void
    {
        $viewer = $this->userWithRole($role, ['tenant_id' => Tenant::factory()->create()->id, 'customer_id' => null]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => Tenant::factory()->create()->id, 'customer_id' => null]);

        $this->assertFalse($this->policy->profile($viewer, $target));
    }

    #[Test]
    #[DataProvider('scopedByExactMatchRoles')]
    public function student_and_trainer_without_scope_cannot_view_profile_scoped_user(string $role): void
    {
        $viewer = $this->userWithRole($role, ['tenant_id' => null, 'customer_id' => null]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => Tenant::factory()->create()->id, 'customer_id' => null]);

        $this->assertFalse($this->policy->profile($viewer, $target));
    }

    public static function scopedByExactMatchRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }

    #[Test]
    public function director_can_view_profile_user_from_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $tenant->id]);

        $this->assertTrue($this->policy->profile($director, $target));
    }

    #[Test]
    public function director_can_view_profile_user_without_tenant_and_customer(): void
    {
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => Tenant::factory()->create()->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => null, 'customer_id' => null]);

        $this->assertTrue($this->policy->profile($director, $target));
    }

    #[Test]
    public function director_cannot_view_profile_user_from_other_tenant(): void
    {
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => Tenant::factory()->create()->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => Tenant::factory()->create()->id]);

        $this->assertFalse($this->policy->profile($director, $target));
    }

    #[Test]
    public function manager_can_view_profile_user_from_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['customer_id' => $customer->id]);

        $this->assertTrue($this->policy->profile($manager, $target));
    }

    #[Test]
    public function manager_can_view_profile_user_without_tenant_and_customer(): void
    {
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => Customer::factory()->create()->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => null, 'customer_id' => null]);

        $this->assertTrue($this->policy->profile($manager, $target));
    }

    #[Test]
    public function manager_cannot_view_profile_user_from_other_customer(): void
    {
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => Customer::factory()->create()->id]);
        $target = $this->userWithRole(RoleNames::STUDENT->value, ['customer_id' => Customer::factory()->create()->id]);

        $this->assertFalse($this->policy->profile($manager, $target));
    }
}
