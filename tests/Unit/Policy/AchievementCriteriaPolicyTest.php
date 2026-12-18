<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Policies\AchievementCriteriaPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaPolicyTest extends TestCase
{
    private AchievementCriteriaPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new AchievementCriteriaPolicy();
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

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_list_show_create_update_delete(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertTrue($this->policy->list($user));
        $this->assertTrue($this->policy->show($user));
        $this->assertTrue($this->policy->create($user));
        $this->assertTrue($this->policy->update($user));
        $this->assertTrue($this->policy->delete($user));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_list_show_create_update_delete(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->assertFalse($this->policy->list($user));
        $this->assertFalse($this->policy->show($user));
        $this->assertFalse($this->policy->create($user));
        $this->assertFalse($this->policy->update($user));
        $this->assertFalse($this->policy->delete($user));
    }
}
