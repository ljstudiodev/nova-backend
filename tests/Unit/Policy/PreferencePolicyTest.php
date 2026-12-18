<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Preference;
use App\Policies\PreferencePolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferencePolicyTest extends TestCase
{
    private PreferencePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new PreferencePolicy();
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create();
        $this->assertTrue($this->policy->show($user, $preference));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_show_for_own_preference(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $preference));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_show_for_other_preference(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create();
        $this->assertFalse($this->policy->show($user, $preference));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create();
        $this->assertTrue($this->policy->update($user, $preference));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_update_for_own_preference(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->update($user, $preference));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_update_for_other_preference(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create();
        $this->assertFalse($this->policy->update($user, $preference));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create();
        $this->assertTrue($this->policy->delete($user, $preference));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_delete_for_own_preference(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $preference));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_delete_for_other_preference(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $preference = Preference::factory()->create();
        $this->assertFalse($this->policy->delete($user, $preference));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function ownershipRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }
}
