<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Policies\AchievementPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementPolicyTest extends TestCase
{
    private AchievementPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new AchievementPolicy();
    }

    public static function allowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function deniedRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }

    public static function allRoles(): array
    {
        return array_merge(self::allowedRoles(), self::deniedRoles());
    }

    #[Test]
    #[DataProvider('allRoles')]
    public function it_allows_list_and_show_for_any_authenticated_role(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->actingAs($user);

        $this->assertTrue($this->policy->list());
        $this->assertTrue($this->policy->show());
    }

    #[Test]
    public function it_denies_list_and_show_when_not_authenticated(): void
    {
        $this->assertFalse($this->policy->list());
        $this->assertFalse($this->policy->show());
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_create_update_delete(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertTrue($this->policy->create($user));
        $this->assertTrue($this->policy->update($user));
        $this->assertTrue($this->policy->delete($user));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_create_update_delete(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertFalse($this->policy->create($user));
        $this->assertFalse($this->policy->update($user));
        $this->assertFalse($this->policy->delete($user));
    }

    public static function seenAtAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'student'   => [RoleNames::STUDENT->value],
        ];
    }

    public static function seenAtDeniedRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    #[DataProvider('seenAtAllowedRoles')]
    public function it_allows_update_seen_at_for_student_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertTrue($this->policy->updateSeenAt($user));
    }

    #[Test]
    #[DataProvider('seenAtDeniedRoles')]
    public function it_denies_update_seen_at_for_trainer_director_and_manager(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertFalse($this->policy->updateSeenAt($user));
    }
}
