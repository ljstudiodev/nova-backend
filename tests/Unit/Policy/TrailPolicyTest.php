<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Trail;
use App\Models\User;
use App\Policies\TrailPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailPolicyTest extends TestCase
{
    private TrailPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new TrailPolicy();
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $trail = Trail::factory()->create();
        $this->assertTrue($this->policy->show($user, $trail));
    }

    #[Test]
    public function it_allows_show_when_creator_is_admin(): void
    {
        $creator = $this->authenticatedUser(RoleNames::ADMIN->value);
        $trail = Trail::factory()->create(['created_by' => $creator->id]);

        $viewer = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->assertTrue($this->policy->show($viewer, $trail));
    }

    #[Test]
    public function it_allows_show_when_creator_is_developer(): void
    {
        $creator = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $trail = Trail::factory()->create(['created_by' => $creator->id]);

        $viewer = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->assertTrue($this->policy->show($viewer, $trail));
    }

    #[Test]
    public function it_allows_show_for_creator(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $this->assertTrue($this->policy->show($user, $trail));
    }

    #[Test]
    public function it_denies_show_when_not_creator_and_creator_not_admin(): void
    {
        $creator = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create(['created_by' => $creator->id]);

        $viewer = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->assertFalse($this->policy->show($viewer, $trail));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $trail = Trail::factory()->create();
        $this->assertTrue($this->policy->update($user, $trail));
    }

    #[Test]
    public function it_allows_update_for_creator(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $this->assertTrue($this->policy->update($user, $trail));
    }

    #[Test]
    public function it_denies_update_for_non_creator(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create();
        $this->assertFalse($this->policy->update($user, $trail));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $trail = Trail::factory()->create();
        $this->assertTrue($this->policy->delete($user, $trail));
    }

    #[Test]
    public function it_allows_delete_for_creator(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $trail));
    }

    #[Test]
    public function it_denies_delete_for_non_creator(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create();
        $this->assertFalse($this->policy->delete($user, $trail));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }
}
