<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Policies\DashboardPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardPolicyTest extends TestCase
{
    private DashboardPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new DashboardPolicy();
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_list(string $role): void
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_list(string $role): void
    {
        $this->assertFalse($this->policy->list($this->authenticatedUser($role)));
    }

    public static function allowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'trainer'   => [RoleNames::TRAINER->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
        ];
    }

    public static function deniedRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
        ];
    }
}
