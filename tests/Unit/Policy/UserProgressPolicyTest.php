<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserProgress;
use App\Policies\UserProgressPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressPolicyTest extends TestCase
{
    private UserProgressPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new UserProgressPolicy();
    }

    #[Test]
    #[DataProvider('ownProgressRoles')]
    public function it_allows_show_for_own_progress(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $progress = UserProgress::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $progress));
    }

    #[Test]
    #[DataProvider('ownProgressRoles')]
    public function it_denies_show_for_other_progress(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $progress = UserProgress::factory()->create();
        $this->assertFalse($this->policy->show($user, $progress));
    }

    #[Test]
    public function it_allows_show_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $progressOwner = User::factory()->create(['customer_id' => $customer->id]);
        $progress = UserProgress::factory()->create(['user_id' => $progressOwner->id]);
        $this->assertTrue($this->policy->show($manager, $progress));
    }

    #[Test]
    public function it_denies_show_for_manager_in_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $progress = UserProgress::factory()->create();
        $this->assertFalse($this->policy->show($manager, $progress));
    }

    #[Test]
    public function it_allows_show_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $progressOwner = User::factory()->create(['tenant_id' => $tenant->id]);
        $progress = UserProgress::factory()->create(['user_id' => $progressOwner->id]);
        $this->assertTrue($this->policy->show($director, $progress));
    }

    #[Test]
    public function it_denies_show_for_director_in_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $progress = UserProgress::factory()->create();
        $this->assertFalse($this->policy->show($director, $progress));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $progress = UserProgress::factory()->create();
        $this->assertTrue($this->policy->show($user, $progress));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $progress = UserProgress::factory()->create();
        $this->assertTrue($this->policy->update($user, $progress));
    }

    #[Test]
    #[DataProvider('nonAdminRoles')]
    public function it_allows_update_for_own_progress(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $progress = UserProgress::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->update($user, $progress));
    }

    #[Test]
    #[DataProvider('nonAdminRoles')]
    public function it_denies_update_for_other_progress(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $progress = UserProgress::factory()->create();
        $this->assertFalse($this->policy->update($user, $progress));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertTrue($this->policy->delete($user));
    }

    #[Test]
    #[DataProvider('nonAdminRoles')]
    public function it_denies_delete_for_non_admin(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertFalse($this->policy->delete($user));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function ownProgressRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }

    public static function nonAdminRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }
}
