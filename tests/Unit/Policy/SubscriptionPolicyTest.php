<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Subscription;
use App\Policies\SubscriptionPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionPolicyTest extends TestCase
{
    private SubscriptionPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new SubscriptionPolicy();
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create();
        $this->assertTrue($this->policy->show($user, $subscription));
    }

    #[Test]
    public function it_allows_show_for_trainer_as_publisher(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create(['publisher_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $subscription));
    }

    #[Test]
    public function it_allows_show_for_trainer_as_subscriber(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create(['subscriber_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $subscription));
    }

    #[Test]
    public function it_denies_show_for_trainer_not_involved(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create();
        $this->assertFalse($this->policy->show($user, $subscription));
    }

    #[Test]
    #[DataProvider('subscriberOnlyRoles')]
    public function it_allows_show_for_subscriber(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create(['subscriber_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $subscription));
    }

    #[Test]
    #[DataProvider('subscriberOnlyRoles')]
    public function it_denies_show_when_not_subscriber(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create();
        $this->assertFalse($this->policy->show($user, $subscription));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertTrue($this->policy->update($user));
    }

    #[Test]
    #[DataProvider('nonAdminRoles')]
    public function it_denies_update_for_non_admin_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertFalse($this->policy->update($user));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create();
        $this->assertTrue($this->policy->delete($user, $subscription));
    }

    #[Test]
    public function it_denies_delete_for_trainer_as_publisher(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create(['publisher_id' => $user->id]);
        $this->assertFalse($this->policy->delete($user, $subscription));
    }

    #[Test]
    public function it_allows_delete_for_trainer_as_subscriber(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create(['subscriber_id' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $subscription));
    }

    #[Test]
    public function it_denies_delete_for_trainer_not_involved(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create();
        $this->assertFalse($this->policy->delete($user, $subscription));
    }

    #[Test]
    #[DataProvider('subscriberOnlyRoles')]
    public function it_denies_delete_when_not_subscriber(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create();
        $this->assertFalse($this->policy->delete($user, $subscription));
    }

    #[Test]
    #[DataProvider('subscriberOnlyRoles')]
    public function it_allows_delete_for_subscriber(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create(['subscriber_id' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $subscription));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function nonAdminRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    public static function subscriberOnlyRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }
}
