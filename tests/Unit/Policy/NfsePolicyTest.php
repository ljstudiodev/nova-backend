<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Nfse;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\NfsePolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfsePolicyTest extends TestCase
{
    private NfsePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new NfsePolicy();
    }

    #[Test]
    public function it_allows_list_for_an_authenticated_user(): void
    {
        $user = $this->authenticatedUser();
        $this->actingAs($user, 'api');
        $this->assertTrue($this->policy->list());
    }

    #[Test]
    #[DataProvider('ownNfseRoles')]
    public function it_allows_show_for_own_nfse(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create(['user_id' => $user->id]);
        $nfse = Nfse::factory()->create(['payment_id' => $payment->id]);

        $this->assertTrue($this->policy->show($user, $nfse));
    }

    #[Test]
    #[DataProvider('ownNfseRoles')]
    public function it_denies_show_for_another_users_nfse(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $nfse = Nfse::factory()->create();

        $this->assertFalse($this->policy->show($user, $nfse));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $nfse = Nfse::factory()->create();

        $this->assertTrue($this->policy->show($user, $nfse));
    }

    #[Test]
    public function it_allows_show_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $nfseOwner = User::factory()->create(['tenant_id' => $tenant->id]);
        $payment = Payment::factory()->create(['user_id' => $nfseOwner->id]);
        $nfse = Nfse::factory()->create(['payment_id' => $payment->id]);

        $this->assertTrue($this->policy->show($director, $nfse));
    }

    #[Test]
    public function it_denies_show_for_director_in_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $nfse = Nfse::factory()->create();

        $this->assertFalse($this->policy->show($director, $nfse));
    }

    #[Test]
    public function it_allows_show_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $nfseOwner = User::factory()->create(['customer_id' => $customer->id]);
        $payment = Payment::factory()->create(['user_id' => $nfseOwner->id]);
        $nfse = Nfse::factory()->create(['payment_id' => $payment->id]);

        $this->assertTrue($this->policy->show($manager, $nfse));
    }

    #[Test]
    public function it_denies_show_for_manager_in_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $nfse = Nfse::factory()->create();

        $this->assertFalse($this->policy->show($manager, $nfse));
    }

    #[Test]
    public function it_allows_create_for_an_authenticated_user(): void
    {
        $user = $this->authenticatedUser();
        $this->actingAs($user, 'api');
        $this->assertTrue($this->policy->create());
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_cancel_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertTrue($this->policy->cancel($user));
    }

    #[Test]
    #[DataProvider('nonAdminRoles')]
    public function it_denies_cancel_for_non_admin_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $this->assertFalse($this->policy->cancel($user));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function ownNfseRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }

    public static function nonAdminRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }
}
