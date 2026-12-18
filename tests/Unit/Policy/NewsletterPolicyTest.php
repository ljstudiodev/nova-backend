<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Customer;
use App\Models\Newsletter;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\NewsletterPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsletterPolicyTest extends TestCase
{
    private NewsletterPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new NewsletterPolicy();
    }

    #[Test]
    #[DataProvider('createAllowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('createDeniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $this->assertTrue($this->policy->update($user, $newsletter));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_update_for_own_newsletter(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->update($user, $newsletter));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_update_for_other_newsletter(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $this->assertFalse($this->policy->update($user, $newsletter));
    }

    #[Test]
    #[DataProvider('updateDeleteDeniedRoles')]
    public function it_denies_update_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $this->assertFalse($this->policy->update($user, $newsletter));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $this->assertTrue($this->policy->delete($user, $newsletter));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_allows_delete_for_own_newsletter(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $newsletter));
    }

    #[Test]
    #[DataProvider('ownershipRoles')]
    public function it_denies_delete_for_other_newsletter(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $this->assertFalse($this->policy->delete($user, $newsletter));
    }

    #[Test]
    #[DataProvider('updateDeleteDeniedRoles')]
    public function it_denies_delete_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $newsletter = Newsletter::factory()->create();
        $this->assertFalse($this->policy->delete($user, $newsletter));
    }

    private function userWith(string $roleName, ?Tenant $tenant = null, ?Customer $customer = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']);
        $user = User::factory()->create([
            'tenant_id' => $tenant?->id,
            'customer_id' => $customer?->id,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    private function newsletterBy(User $author, bool $active): Newsletter
    {
        return Newsletter::factory()->create(['user_id' => $author->id, 'is_active' => $active]);
    }

    private function subscribe(User $subscriber, User $publisher): Subscription
    {
        return Subscription::create([
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::USER_FOLLOW->value,
        ]);
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer_for_any_newsletter(string $role): void
    {
        $user = $this->userWith($role);
        $author = $this->userWith(RoleNames::TRAINER->value, Tenant::factory()->create());

        $this->assertTrue($this->policy->show($user, $this->newsletterBy($author, false)));
        $this->assertTrue($this->policy->show($user, $this->newsletterBy($author, true)));
    }

    #[Test]
    #[DataProvider('readerRoles')]
    public function it_denies_show_from_other_tenant_for_student_and_manager(string $role): void
    {
        $customer = Customer::factory()->create();
        $user = $this->userWith($role, $customer->tenant, $customer);
        $otherCustomer = Customer::factory()->create();
        $author = $this->userWith(RoleNames::TRAINER->value, $otherCustomer->tenant, $otherCustomer);

        $this->assertFalse($this->policy->show($user, $this->newsletterBy($author, true)));
    }

    #[Test]
    #[DataProvider('readerRoles')]
    public function it_allows_show_active_from_admin_but_not_inactive_for_student_and_manager(string $role): void
    {
        $customer = Customer::factory()->create();
        $user = $this->userWith($role, $customer->tenant, $customer);
        $admin = $this->userWith(RoleNames::ADMIN->value);
        $this->subscribe($user, $admin);

        $this->assertTrue($this->policy->show($user, $this->newsletterBy($admin, true)));
        $this->assertFalse($this->policy->show($user, $this->newsletterBy($admin, false)));
    }

    #[Test]
    #[DataProvider('subscriberRoles')]
    public function it_denies_show_from_admin_without_subscription(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = $this->userWith($role, $tenant, $customer);
        $admin = $this->userWith(RoleNames::ADMIN->value);

        $this->assertFalse($this->policy->show($user, $this->newsletterBy($admin, true)));
    }

    #[Test]
    #[DataProvider('subscriberRoles')]
    public function it_denies_show_when_subscription_was_removed_and_allows_after_subscribing_again(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = $this->userWith($role, $tenant, $customer);
        $admin = $this->userWith(RoleNames::ADMIN->value);
        $newsletter = $this->newsletterBy($admin, true);
        $subscription = $this->subscribe($user, $admin);

        $this->assertTrue($this->policy->show($user, $newsletter));

        $subscription->delete();
        $this->assertFalse($this->policy->show($user, $newsletter));

        // Sem soft delete nao ha restore: o user se inscreve de novo.
        $this->subscribe($user, $admin);
        $this->assertTrue($this->policy->show($user, $newsletter));
    }

    #[Test]
    #[DataProvider('subscriberRoles')]
    public function it_does_not_use_subscriptions_of_other_users(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = $this->userWith($role, $tenant, $customer);
        $other = $this->userWith(RoleNames::STUDENT->value, $tenant, $customer);
        $admin = $this->userWith(RoleNames::ADMIN->value);
        $this->subscribe($other, $admin);

        $this->assertFalse($this->policy->show($user, $this->newsletterBy($admin, true)));
    }

    #[Test]
    #[DataProvider('hierarchyReaderRoles')]
    public function it_denies_show_from_other_customer_of_same_tenant(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $otherCustomer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = $this->userWith($role, $tenant, $customer);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $otherCustomer);

        $this->assertFalse($this->policy->show($user, $this->newsletterBy($manager, true)));
    }

    #[Test]
    #[DataProvider('hierarchyReaderRoles')]
    public function it_denies_customer_content_to_reader_without_customer(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = $this->userWith($role, $tenant);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);

        $this->assertFalse($this->policy->show($user, $this->newsletterBy($manager, true)));
    }

    #[Test]
    #[DataProvider('authorRoles')]
    public function it_allows_author_to_show_own_active_and_inactive(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $author = $this->userWith($role, $tenant, $customer);

        $this->assertTrue($this->policy->show($author, $this->newsletterBy($author, true)));
        $this->assertTrue($this->policy->show($author, $this->newsletterBy($author, false)));
    }

    #[Test]
    #[DataProvider('authorRoles')]
    public function it_allows_trainer_and_manager_to_show_only_active_from_admins(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->userWith($role, $tenant);
        $admin = $this->userWith(RoleNames::ADMIN->value);
        $this->subscribe($user, $admin);

        $this->assertTrue($this->policy->show($user, $this->newsletterBy($admin, true)));
        $this->assertFalse($this->policy->show($user, $this->newsletterBy($admin, false)));
    }

    #[Test]
    #[DataProvider('authorRoles')]
    public function it_denies_trainer_and_manager_to_show_other_tenants(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->userWith($role, $tenant);
        $otherDirector = $this->userWith(RoleNames::DIRECTOR->value, Tenant::factory()->create());

        $this->assertFalse($this->policy->show($user, $this->newsletterBy($otherDirector, true)));
    }

    #[Test]
    public function it_allows_director_to_show_newsletters_from_managers_of_any_customer(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $director = $this->userWith(RoleNames::DIRECTOR->value, $tenant);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);

        $this->assertTrue($this->policy->show($director, $this->newsletterBy($manager, true)));
        $this->assertTrue($this->policy->show($director, $this->newsletterBy($manager, false)));
    }

    #[Test]
    public function it_allows_director_to_show_active_and_inactive_from_own_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->userWith(RoleNames::DIRECTOR->value, $tenant);
        $author = $this->userWith(RoleNames::TRAINER->value, $tenant);

        $this->assertTrue($this->policy->show($director, $this->newsletterBy($author, true)));
        $this->assertTrue($this->policy->show($director, $this->newsletterBy($author, false)));
    }

    #[Test]
    public function it_allows_director_to_show_only_active_from_admins(): void
    {
        $director = $this->userWith(RoleNames::DIRECTOR->value, Tenant::factory()->create());
        $admin = $this->userWith(RoleNames::ADMIN->value);
        $this->subscribe($director, $admin);

        $this->assertTrue($this->policy->show($director, $this->newsletterBy($admin, true)));
        $this->assertFalse($this->policy->show($director, $this->newsletterBy($admin, false)));
    }

    #[Test]
    public function it_denies_director_to_show_other_tenant_and_authors_without_tenant(): void
    {
        $director = $this->userWith(RoleNames::DIRECTOR->value, Tenant::factory()->create());
        $otherTenantAuthor = $this->userWith(RoleNames::TRAINER->value, Tenant::factory()->create());
        $noTenantAuthor = $this->userWith(RoleNames::TRAINER->value);

        $this->assertFalse($this->policy->show($director, $this->newsletterBy($otherTenantAuthor, true)));
        $this->assertFalse($this->policy->show($director, $this->newsletterBy($noTenantAuthor, true)));
    }

    #[Test]
    #[DataProvider('readerRoles')]
    public function it_allows_show_active_but_not_inactive_from_director_of_same_tenant_for_student_and_manager(string $role): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = $this->userWith($role, $tenant, $customer);
        $director = $this->userWith(RoleNames::DIRECTOR->value, $tenant);
        $this->subscribe($user, $director);

        $this->assertTrue($this->policy->show($user, $this->newsletterBy($director, true)));
        $this->assertFalse($this->policy->show($user, $this->newsletterBy($director, false)));
    }

    #[Test]
    public function it_allows_student_to_show_active_but_not_inactive_from_manager_of_same_customer(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $student = $this->userWith(RoleNames::STUDENT->value, $tenant, $customer);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);
        $this->subscribe($student, $manager);

        $this->assertTrue($this->policy->show($student, $this->newsletterBy($manager, true)));
        $this->assertFalse($this->policy->show($student, $this->newsletterBy($manager, false)));
    }

    #[Test]
    public function it_denies_student_without_customer_to_show_manager_content(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $student = $this->userWith(RoleNames::STUDENT->value, $tenant);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);

        $this->assertFalse($this->policy->show($student, $this->newsletterBy($manager, true)));
    }

    #[Test]
    public function it_allows_manager_to_show_any_state_from_authors_of_same_customer(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);
        $otherManager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);
        $trainer = $this->userWith(RoleNames::TRAINER->value, $tenant, $customer);

        foreach ([$otherManager, $trainer] as $author) {
            $this->assertTrue($this->policy->show($manager, $this->newsletterBy($author, true)));
            $this->assertTrue($this->policy->show($manager, $this->newsletterBy($author, false)));
        }
    }

    #[Test]
    public function it_denies_manager_to_show_inactive_from_director_of_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);
        $director = $this->userWith(RoleNames::DIRECTOR->value, $tenant);

        $this->assertFalse($this->policy->show($manager, $this->newsletterBy($director, false)));
    }

    #[Test]
    public function it_denies_manager_to_show_non_director_authors_of_same_tenant_from_other_customers(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $otherCustomer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);
        $otherManager = $this->userWith(RoleNames::MANAGER->value, $tenant, $otherCustomer);
        $otherTrainer = $this->userWith(RoleNames::TRAINER->value, $tenant, $otherCustomer);

        foreach ([$otherManager, $otherTrainer] as $author) {
            $this->assertFalse($this->policy->show($manager, $this->newsletterBy($author, true)));
            $this->assertFalse($this->policy->show($manager, $this->newsletterBy($author, false)));
        }
    }

    #[Test]
    public function it_denies_trainer_to_show_other_authors_even_from_same_customer(): void
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $trainer = $this->userWith(RoleNames::TRAINER->value, $tenant, $customer);
        $manager = $this->userWith(RoleNames::MANAGER->value, $tenant, $customer);
        $director = $this->userWith(RoleNames::DIRECTOR->value, $tenant);

        $this->assertFalse($this->policy->show($trainer, $this->newsletterBy($manager, true)));
        $this->assertFalse($this->policy->show($trainer, $this->newsletterBy($director, true)));
    }

    public static function readerRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'manager' => [RoleNames::MANAGER->value],
        ];
    }

    /** Papéis que consomem newsletters de terceiros via subscription. */
    public static function subscriberRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'trainer'  => [RoleNames::TRAINER->value],
            'manager'  => [RoleNames::MANAGER->value],
            'director' => [RoleNames::DIRECTOR->value],
        ];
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
        ];
    }

    public static function createAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'trainer'   => [RoleNames::TRAINER->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
        ];
    }

    public static function createDeniedRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    /** Papéis que leem conteúdo do tenant e do próprio customer (Student, Trainer e Manager). */
    public static function hierarchyReaderRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
            'manager' => [RoleNames::MANAGER->value],
        ];
    }

    /** Papéis que, além de ler a hierarquia, veem as próprias newsletters em qualquer estado. */
    public static function authorRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'manager' => [RoleNames::MANAGER->value],
        ];
    }

    public static function updateDeleteDeniedRoles(): array
    {
        return [
            'manager' => [RoleNames::MANAGER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }
}
