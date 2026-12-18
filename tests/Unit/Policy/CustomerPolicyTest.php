<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Policies\CustomerPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerPolicyTest extends TestCase
{
    private CustomerPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new CustomerPolicy();
    }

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

    #[Test]
    #[DataProvider('listAllowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('listDeniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('showDeniedRoles')]
    public function it_denies_show_for_trainer_and_student(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $customer = Customer::factory()->create();
        $this->assertFalse($this->policy->show($user, $customer));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $customer = Customer::factory()->create();
        $this->assertTrue($this->policy->show($user, $customer));
    }

    #[Test]
    public function it_allows_show_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->tenant_id = $tenant->id;
        $user->save();

        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $this->assertTrue($this->policy->show($user, $customer));
    }

    #[Test]
    public function it_denies_show_for_director_in_different_tenant(): void
    {
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->tenant_id = Tenant::factory()->create()->id;
        $user->save();

        $customer = Customer::factory()->create();
        $this->assertFalse($this->policy->show($user, $customer));
    }

    #[Test]
    public function it_allows_show_for_manager_of_own_customer(): void
    {
        $customer = Customer::factory()->create();
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->customer_id = $customer->id;
        $user->save();

        $this->assertTrue($this->policy->show($user, $customer));
    }

    #[Test]
    public function it_denies_show_for_manager_of_other_customer(): void
    {
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->customer_id = Customer::factory()->create()->id;
        $user->save();

        $otherCustomer = Customer::factory()->create();
        $this->assertFalse($this->policy->show($user, $otherCustomer));
    }

    #[Test]
    #[DataProvider('updateDeniedRoles')]
    public function it_denies_update_for_trainer_and_student(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $customer = Customer::factory()->create();
        $this->assertFalse($this->policy->update($user, $customer));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $customer = Customer::factory()->create();
        $this->assertTrue($this->policy->update($user, $customer));
    }

    #[Test]
    public function it_allows_update_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->tenant_id = $tenant->id;
        $user->save();

        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $this->assertTrue($this->policy->update($user, $customer));
    }

    #[Test]
    public function it_allows_update_for_manager_of_own_customer(): void
    {
        $customer = Customer::factory()->create();
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->customer_id = $customer->id;
        $user->save();

        $this->assertTrue($this->policy->update($user, $customer));
    }

    #[Test]
    public function it_denies_update_for_manager_of_other_customer(): void
    {
        $user = $this->authenticatedUser(RoleNames::MANAGER->value);
        $user->customer_id = Customer::factory()->create()->id;
        $user->save();

        $this->assertFalse($this->policy->update($user, Customer::factory()->create()));
    }

    #[Test]
    #[DataProvider('deleteDeniedRoles')]
    public function it_denies_delete(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $customer = Customer::factory()->create();
        $this->assertFalse($this->policy->delete($user, $customer));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $customer = Customer::factory()->create();
        $this->assertTrue($this->policy->delete($user, $customer));
    }

    #[Test]
    public function it_allows_delete_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->tenant_id = $tenant->id;
        $user->save();

        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $this->assertTrue($this->policy->delete($user, $customer));
    }

    #[Test]
    public function it_denies_delete_for_director_in_different_tenant(): void
    {
        $user = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $user->tenant_id = Tenant::factory()->create()->id;
        $user->save();

        $this->assertFalse($this->policy->delete($user, Customer::factory()->create()));
    }

    public static function listAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'director'  => [RoleNames::DIRECTOR->value],
        ];
    }

    public static function listDeniedRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
            'manager' => [RoleNames::MANAGER->value],
        ];
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function showDeniedRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    public static function updateDeniedRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    public static function deleteDeniedRoles(): array
    {
        return [
            'manager' => [RoleNames::MANAGER->value],
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }
}
