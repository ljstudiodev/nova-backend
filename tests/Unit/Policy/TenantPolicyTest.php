<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Policies\TenantPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TenantPolicyTest extends TestCase
{
    private TenantPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new TenantPolicy();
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

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_show(string $role): void
    {
        $this->assertTrue($this->policy->show($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_show(string $role): void
    {
        $this->assertFalse($this->policy->show($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_update(string $role): void
    {
        $this->assertTrue($this->policy->update($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_update(string $role): void
    {
        $this->assertFalse($this->policy->update($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_delete(string $role): void
    {
        $this->assertTrue($this->policy->delete($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_delete(string $role): void
    {
        $this->assertFalse($this->policy->delete($this->authenticatedUser($role)));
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
}
