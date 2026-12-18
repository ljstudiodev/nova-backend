<?php

namespace Tests\Unit\Policy;

use App\Enums\RoleNames;
use App\Models\ApiException;
use App\Models\User;
use App\Policies\ApiExceptionPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionPolicyTest extends TestCase
{
    private ApiExceptionPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ApiExceptionPolicy();
    }

    #[Test]
    public function only_the_developer_can_list_exceptions()
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser(RoleNames::DEVELOPER->value)));
    }

    #[Test]
    #[DataProvider('otherRoles')]
    public function every_other_role_is_denied(string $role)
    {
        $this->assertFalse($this->policy->list($this->authenticatedUser($role)));
    }

    public static function otherRoles(): array
    {
        return [
            'admin' => [RoleNames::ADMIN->value],
            'trainer' => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager' => [RoleNames::MANAGER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    public function a_user_without_a_role_is_denied()
    {
        $this->assertFalse($this->policy->list(User::factory()->create()));
    }

    #[Test]
    public function the_gate_resolves_the_policy_for_the_model()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->assertTrue($developer->can('list', ApiException::class));
        $this->assertFalse($admin->can('list', ApiException::class));
    }
}
