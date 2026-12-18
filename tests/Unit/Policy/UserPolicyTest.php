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

class UserPolicyTest extends TestCase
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

    // --- hierarquia de roles (show / update) ---
    // ranking: Developer(1) > Admin(2) > Director(3) > Manager(4) > Trainer(5) > Student(6)

    #[Test]
    #[DataProvider('developerTargets')]
    public function developer_can_show_and_update_any_role(string $targetRole): void
    {
        $developer = $this->userWithRole(RoleNames::DEVELOPER->value);
        $target = $this->userWithRole($targetRole);

        $this->assertTrue($this->policy->show($developer, $target));
        $this->assertTrue($this->policy->update($developer, $target));
    }

    #[Test]
    #[DataProvider('adminTargets')]
    public function admin_can_show_and_update_same_or_lower_roles(string $targetRole, bool $expected): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);
        $target = $this->userWithRole($targetRole);

        $this->assertSame($expected, $this->policy->show($admin, $target));
        $this->assertSame($expected, $this->policy->update($admin, $target));
    }

    #[Test]
    #[DataProvider('directorTargets')]
    public function director_can_show_and_update_only_lower_roles_in_same_tenant(string $targetRole, bool $expected): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $target = $this->userWithRole($targetRole, ['tenant_id' => $tenant->id]);

        $this->assertSame($expected, $this->policy->show($director, $target));
        $this->assertSame($expected, $this->policy->update($director, $target));
    }

    #[Test]
    #[DataProvider('managerTargets')]
    public function manager_can_show_and_update_only_lower_roles_in_same_customer(string $targetRole, bool $expected): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);
        $target = $this->userWithRole($targetRole, ['customer_id' => $customer->id]);

        $this->assertSame($expected, $this->policy->show($manager, $target));
        $this->assertSame($expected, $this->policy->update($manager, $target));
    }

    #[Test]
    public function director_cannot_show_or_update_a_lower_role_from_another_tenant(): void
    {
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => Tenant::factory()->create()->id]);
        $student = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => Tenant::factory()->create()->id]);

        $this->assertFalse($this->policy->show($director, $student));
        $this->assertFalse($this->policy->update($director, $student));
    }

    #[Test]
    public function manager_cannot_show_or_update_a_lower_role_from_another_customer(): void
    {
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => Customer::factory()->create()->id]);
        $student = $this->userWithRole(RoleNames::STUDENT->value, ['customer_id' => Customer::factory()->create()->id]);

        $this->assertFalse($this->policy->show($manager, $student));
        $this->assertFalse($this->policy->update($manager, $student));
    }

    #[Test]
    public function admin_can_show_and_update_himself(): void
    {
        $admin = $this->userWithRole(RoleNames::ADMIN->value);

        $this->assertTrue($this->policy->show($admin, $admin));
        $this->assertTrue($this->policy->update($admin, $admin));
    }

    #[Test]
    public function director_and_manager_can_show_and_update_themselves(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);

        $this->assertTrue($this->policy->show($director, $director));
        $this->assertTrue($this->policy->update($director, $director));
        $this->assertTrue($this->policy->show($manager, $manager));
        $this->assertTrue($this->policy->update($manager, $manager));
    }

    #[Test]
    public function director_and_manager_still_cannot_reach_a_peer_of_the_same_role(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create();
        $director = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $otherDirector = $this->userWithRole(RoleNames::DIRECTOR->value, ['tenant_id' => $tenant->id]);
        $manager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);
        $otherManager = $this->userWithRole(RoleNames::MANAGER->value, ['customer_id' => $customer->id]);

        $this->assertFalse($this->policy->show($director, $otherDirector));
        $this->assertFalse($this->policy->update($director, $otherDirector));
        $this->assertFalse($this->policy->show($manager, $otherManager));
        $this->assertFalse($this->policy->update($manager, $otherManager));
    }

    public static function developerTargets(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
            'trainer'   => [RoleNames::TRAINER->value],
            'student'   => [RoleNames::STUDENT->value],
        ];
    }

    public static function adminTargets(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value, false],
            'admin'     => [RoleNames::ADMIN->value, true],
            'director'  => [RoleNames::DIRECTOR->value, true],
            'manager'   => [RoleNames::MANAGER->value, true],
            'trainer'   => [RoleNames::TRAINER->value, true],
            'student'   => [RoleNames::STUDENT->value, true],
        ];
    }

    public static function directorTargets(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value, false],
            'admin'     => [RoleNames::ADMIN->value, false],
            'director'  => [RoleNames::DIRECTOR->value, false],
            'manager'   => [RoleNames::MANAGER->value, true],
            'trainer'   => [RoleNames::TRAINER->value, true],
            'student'   => [RoleNames::STUDENT->value, true],
        ];
    }

    public static function managerTargets(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value, false],
            'admin'     => [RoleNames::ADMIN->value, false],
            'director'  => [RoleNames::DIRECTOR->value, false],
            'manager'   => [RoleNames::MANAGER->value, false],
            'trainer'   => [RoleNames::TRAINER->value, true],
            'student'   => [RoleNames::STUDENT->value, true],
        ];
    }

    // --- list ---

    #[Test]
    #[DataProvider('listAllowedRoles')]
    public function it_allows_list(string $role): void
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('listDeniedRoles')]
    public function it_denies_list(string $role): void
    {
        $this->assertFalse($this->policy->list($this->authenticatedUser($role)));
    }

    // --- create ---

    #[Test]
    #[DataProvider('createAllowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('createDeniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    // --- show ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $model = $this->userWithRole(RoleNames::STUDENT->value);
        $this->assertTrue($this->policy->show($user, $model));
    }

    #[Test]
    #[DataProvider('selfOnlyRoles')]
    public function it_allows_show_for_self(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertTrue($this->policy->show($user, $user));
    }

    #[Test]
    #[DataProvider('selfOnlyRoles')]
    public function it_denies_show_for_other_user(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $other = User::factory()->create();
        $this->assertFalse($this->policy->show($user, $other));
    }

    #[Test]
    public function it_allows_show_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $model = $this->userWithRole(RoleNames::STUDENT->value, ['tenant_id' => $tenant->id]);
        $this->assertTrue($this->policy->show($director, $model));
    }

    #[Test]
    public function it_denies_show_for_director_in_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $model = User::factory()->create();
        $this->assertFalse($this->policy->show($director, $model));
    }

    #[Test]
    public function it_allows_show_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $model = $this->userWithRole(RoleNames::STUDENT->value, ['customer_id' => $customer->id]);
        $this->assertTrue($this->policy->show($manager, $model));
    }

    #[Test]
    public function it_denies_show_for_manager_in_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $model = User::factory()->create();
        $this->assertFalse($this->policy->show($manager, $model));
    }

    // --- update ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $model = $this->userWithRole(RoleNames::STUDENT->value);
        $this->assertTrue($this->policy->update($user, $model));
    }

    #[Test]
    #[DataProvider('selfOnlyRoles')]
    public function it_allows_update_for_self(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertTrue($this->policy->update($user, $user));
    }

    #[Test]
    #[DataProvider('selfOnlyRoles')]
    public function it_denies_update_for_other_user(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $other = User::factory()->create();
        $this->assertFalse($this->policy->update($user, $other));
    }

    // --- hardDelete (so Admin e Developer) ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_hard_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertTrue($this->policy->hardDelete($user));
    }

    #[Test]
    #[DataProvider('hardDeleteDeniedRoles')]
    public function it_denies_hard_delete_for_every_other_role(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertFalse($this->policy->hardDelete($user));
    }

    public static function hardDeleteDeniedRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager' => [RoleNames::MANAGER->value],
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    // --- delete ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $model = User::factory()->create();
        $this->assertTrue($this->policy->delete($user, $model));
    }

    #[Test]
    #[DataProvider('selfOnlyRoles')]
    public function it_denies_delete_for_student_and_trainer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertFalse($this->policy->delete($user, $user));
    }

    #[Test]
    public function it_allows_delete_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $model = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->assertTrue($this->policy->delete($director, $model));
    }

    #[Test]
    public function it_allows_delete_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $model = User::factory()->create(['customer_id' => $customer->id]);
        $this->assertTrue($this->policy->delete($manager, $model));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function selfOnlyRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }

    public static function listAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
            'trainer'   => [RoleNames::TRAINER->value],
        ];
    }

    public static function listDeniedRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    public static function createAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
        ];
    }

    public static function createDeniedRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }
}
