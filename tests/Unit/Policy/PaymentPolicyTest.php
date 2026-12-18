<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\PaymentPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentPolicyTest extends TestCase
{
    private PaymentPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new PaymentPolicy();
    }

    #[Test]
    #[DataProvider('ownPaymentRoles')]
    public function it_allows_show_for_own_payment(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $payment));
    }

    #[Test]
    #[DataProvider('ownPaymentRoles')]
    public function it_denies_show_for_other_payment(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create();
        $this->assertFalse($this->policy->show($user, $payment));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create();
        $this->assertTrue($this->policy->show($user, $payment));
    }

    #[Test]
    public function it_allows_show_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $paymentOwner = User::factory()->create(['tenant_id' => $tenant->id]);
        $payment = Payment::factory()->create(['user_id' => $paymentOwner->id]);

        $this->assertTrue($this->policy->show($director, $payment));
    }

    #[Test]
    public function it_denies_show_for_director_in_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $payment = Payment::factory()->create();
        $this->assertFalse($this->policy->show($director, $payment));
    }

    #[Test]
    public function it_allows_show_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $paymentOwner = User::factory()->create(['customer_id' => $customer->id]);
        $payment = Payment::factory()->create(['user_id' => $paymentOwner->id]);

        $this->assertTrue($this->policy->show($manager, $payment));
    }

    #[Test]
    public function it_denies_show_for_manager_in_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $payment = Payment::factory()->create();
        $this->assertFalse($this->policy->show($manager, $payment));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_cancel_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create();
        $this->assertTrue($this->policy->cancel($user, $payment));
    }

    #[Test]
    #[DataProvider('ownPaymentCancelRoles')]
    public function it_allows_cancel_for_own_payment(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->cancel($user, $payment));
    }

    #[Test]
    #[DataProvider('ownPaymentCancelRoles')]
    public function it_denies_cancel_for_other_payment(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $payment = Payment::factory()->create();
        $this->assertFalse($this->policy->cancel($user, $payment));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function ownPaymentRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
        ];
    }

    public static function ownPaymentCancelRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }
}
