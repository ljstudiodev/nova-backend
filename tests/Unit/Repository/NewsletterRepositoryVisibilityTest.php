<?php

namespace Repository;

use App\DTO\Repository\NewsletterRepositoryDTO;
use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Customer;
use App\Models\Newsletter;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Implementation\NewsletterRepository;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Regras de visibilidade das newsletters por role:
 * - Student: newsletters ativas dos publishers que ele segue (subscription ativa)
 * - Trainer: as proprias (ativas ou nao, rascunhos) + ativas dos publishers que segue
 * - Manager: autores do mesmo customer (ativas ou nao) + ativas dos publishers que segue
 * - Director: autores do tenant (ativas ou nao) + ativas dos publishers que segue
 * - Admin/Developer: tudo, filtrando apenas o que for enviado
 *
 * Subscriptions removidas (soft delete, opt-out do usuario) nao contam.
 */
class NewsletterRepositoryVisibilityTest extends TestCase
{
    private NewsletterRepository $repository;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Customer $customerA;
    private Customer $customerB;

    private User $admin;
    private User $developer;
    private User $trainerA;
    private User $trainerB;
    private User $trainerNoLink;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(NewsletterRepository::class);

        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();
        $this->customerA = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerB = Customer::factory()->create(['tenant_id' => $this->tenantB->id]);

        $this->admin = $this->makeUser(RoleNames::ADMIN->value);
        $this->developer = $this->makeUser(RoleNames::DEVELOPER->value);
        $this->trainerA = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA);
        $this->trainerB = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB, $this->customerB);
        $this->trainerNoLink = $this->makeUser(RoleNames::TRAINER->value);

        $this->makeNewsletters('admin', $this->admin);
        $this->makeNewsletters('developer', $this->developer);
        $this->makeNewsletters('trainerA', $this->trainerA);
        $this->makeNewsletters('trainerB', $this->trainerB);
        $this->makeNewsletters('trainerNoLink', $this->trainerNoLink);
    }

    private function makeUser(string $roleName, ?Tenant $tenant = null, ?Customer $customer = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']);
        $user = User::factory()->create([
            'tenant_id' => $tenant?->id,
            'customer_id' => $customer?->id,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    private function makeNewsletters(string $prefix, User $author): void
    {
        Newsletter::factory()->create(['user_id' => $author->id, 'title' => "$prefix-active", 'is_active' => true]);
        Newsletter::factory()->create(['user_id' => $author->id, 'title' => "$prefix-inactive", 'is_active' => false]);
    }

    private function subscribe(User $subscriber, User ...$publishers): void
    {
        foreach ($publishers as $publisher) {
            Subscription::create([
                'subscriber_id' => $subscriber->id,
                'publisher_id' => $publisher->id,
                'reason' => SubscriptionReasons::USER_FOLLOW->value,
            ]);
        }
    }

    private function titles(array $filters): array
    {
        $dto = NewsletterRepositoryDTO::fromArray(array_merge(['perPage' => 'all'], $filters));

        return $this->repository->getNewsletters($dto)->pluck('title')->all();
    }

    /**
     * Hierarquia do tenant A: Director (sem customer), Managers dos customers A e A2 e outro Manager do customer A.
     */
    private function hierarchyAuthors(): array
    {
        $customerA2 = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);

        $authors = [
            'directorA' => $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA),
            'managerA' => $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA),
            'managerAb' => $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA),
            'managerA2' => $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $customerA2),
        ];

        foreach ($authors as $prefix => $author) {
            $this->makeNewsletters($prefix, $author);
        }

        return $authors;
    }

    // ---------------------------------------------------------------- Student

    #[Test]
    public function student_sees_only_active_from_subscribed_publishers(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->admin, $this->trainerA);

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        $this->assertEqualsCanonicalizing(['admin-active', 'trainerA-active'], $titles);
    }

    #[Test]
    public function student_without_subscriptions_sees_nothing_even_from_own_tenant_and_admins(): void
    {
        $this->hierarchyAuthors();
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        $this->assertSame([], $titles);
    }

    #[Test]
    public function student_cannot_see_inactive_even_when_subscribed(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->admin, $this->trainerA);

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
        ]);

        $this->assertNotContains('trainerA-inactive', $titles);
        $this->assertNotContains('admin-inactive', $titles);
    }

    #[Test]
    public function student_does_not_see_publishers_followed_only_by_other_users(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $otherStudent = $this->makeUser(RoleNames::STUDENT->value, $this->tenantB, $this->customerB);
        $this->subscribe($student, $this->admin);
        $this->subscribe($otherStudent, $this->trainerB);

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
        ]);

        $this->assertEqualsCanonicalizing(['admin-active'], $titles);
    }

    #[Test]
    public function student_ignores_deleted_subscription_and_sees_it_again_after_subscribing_again(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->admin);
        $filters = ['role' => RoleNames::STUDENT->value, 'subscriber_id' => $student->id];

        $subscription = Subscription::where('subscriber_id', $student->id)->firstOrFail();
        $subscription->delete();

        $this->assertSame([], $this->titles($filters));

        // Sem soft delete nao ha restore: o user se inscreve de novo.
        $this->subscribe($student, $this->admin);

        $this->assertEqualsCanonicalizing(['admin-active'], $this->titles($filters));
    }

    #[Test]
    public function student_does_not_see_publishers_that_were_soft_deleted(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->admin, $this->trainerA);
        $this->trainerA->delete();

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
        ]);

        $this->assertEqualsCanonicalizing(['admin-active'], $titles);
    }

    #[Test]
    public function student_with_customer_sees_active_from_subscribed_hierarchy_only(): void
    {
        $authors = $this->hierarchyAuthors();
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe(
            $student,
            $authors['directorA'], $authors['managerA'], $authors['managerAb'],
            $this->admin, $this->developer
        );

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        foreach (['directorA-active', 'managerA-active', 'managerAb-active', 'admin-active', 'developer-active'] as $visible) {
            $this->assertContains($visible, $titles);
        }
        foreach (['directorA-inactive', 'managerA-inactive', 'managerA2-active', 'managerA2-inactive',
                     'trainerA-active', 'trainerB-active', 'admin-inactive'] as $hidden) {
            $this->assertNotContains($hidden, $titles);
        }
    }

    #[Test]
    public function student_without_customer_sees_active_from_subscribed_director_and_admins_only(): void
    {
        $authors = $this->hierarchyAuthors();
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA);
        $this->subscribe($student, $authors['directorA'], $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::STUDENT->value,
            'subscriber_id' => $student->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => null,
        ]);

        $this->assertEqualsCanonicalizing(['directorA-active', 'admin-active', 'developer-active'], $titles);
    }

    // ---------------------------------------------------------------- Trainer

    #[Test]
    public function trainer_sees_own_drafts_and_active_from_subscribed_publishers(): void
    {
        $this->subscribe($this->trainerA, $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::TRAINER->value,
            'subscriber_id' => $this->trainerA->id,
            'user_id' => $this->trainerA->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'trainerA-inactive', 'admin-active', 'developer-active'],
            $titles
        );
    }

    #[Test]
    public function trainer_without_subscriptions_sees_only_own_newsletters(): void
    {
        $titles = $this->titles([
            'role' => RoleNames::TRAINER->value,
            'subscriber_id' => $this->trainerA->id,
            'user_id' => $this->trainerA->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        $this->assertEqualsCanonicalizing(['trainerA-active', 'trainerA-inactive'], $titles);
    }

    #[Test]
    public function trainer_never_sees_other_authors_newsletters_unless_subscribed(): void
    {
        $this->hierarchyAuthors();
        $this->subscribe($this->trainerA, $this->admin);

        $titles = $this->titles([
            'role' => RoleNames::TRAINER->value,
            'subscriber_id' => $this->trainerA->id,
            'user_id' => $this->trainerA->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        foreach (['managerA-active', 'managerAb-active', 'managerA2-active', 'directorA-active',
                     'trainerB-active', 'trainerNoLink-active', 'admin-inactive', 'developer-active'] as $hidden) {
            $this->assertNotContains($hidden, $titles);
        }
    }

    #[Test]
    public function trainer_filtering_inactive_sees_only_own_inactive(): void
    {
        $this->subscribe($this->trainerA, $this->admin);

        $titles = $this->titles([
            'role' => RoleNames::TRAINER->value,
            'subscriber_id' => $this->trainerA->id,
            'user_id' => $this->trainerA->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'is_active' => false,
        ]);

        $this->assertEqualsCanonicalizing(['trainerA-inactive'], $titles);
    }

    #[Test]
    public function trainer_filtering_active_sees_own_active_and_subscribed_active(): void
    {
        $this->subscribe($this->trainerA, $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::TRAINER->value,
            'subscriber_id' => $this->trainerA->id,
            'user_id' => $this->trainerA->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'is_active' => true,
        ]);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'admin-active', 'developer-active'],
            $titles
        );
    }

    // ---------------------------------------------------------------- Manager

    #[Test]
    public function manager_sees_own_customer_in_any_state_plus_active_from_subscribed_publishers(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $this->subscribe($manager, $authors['directorA'], $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        $this->assertEqualsCanonicalizing([
            'trainerA-active', 'trainerA-inactive',
            'managerA-active', 'managerA-inactive',
            'managerAb-active', 'managerAb-inactive',
            'directorA-active',
            'admin-active', 'developer-active',
        ], $titles);
    }

    #[Test]
    public function manager_without_subscriptions_sees_only_own_customer(): void
    {
        $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        $this->assertEqualsCanonicalizing([
            'trainerA-active', 'trainerA-inactive',
            'managerA-active', 'managerA-inactive',
            'managerAb-active', 'managerAb-inactive',
        ], $titles);
    }

    #[Test]
    public function manager_does_not_see_other_customers_other_tenants_nor_inactive_from_subscribed_publishers(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $this->subscribe($manager, $authors['directorA'], $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
        ]);

        foreach (['managerA2-active', 'managerA2-inactive', 'directorA-inactive',
                     'trainerB-active', 'trainerB-inactive', 'trainerNoLink-active',
                     'admin-inactive', 'developer-inactive'] as $hidden) {
            $this->assertNotContains($hidden, $titles);
        }
    }

    #[Test]
    public function manager_filtering_inactive_sees_only_drafts_of_own_customer(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $this->subscribe($manager, $authors['directorA'], $this->admin);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'is_active' => false,
        ]);

        $this->assertEqualsCanonicalizing(
            ['trainerA-inactive', 'managerA-inactive', 'managerAb-inactive'],
            $titles
        );
    }

    #[Test]
    public function manager_filtering_active_keeps_scope(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $this->subscribe($manager, $authors['directorA'], $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'is_active' => true,
        ]);

        $this->assertEqualsCanonicalizing([
            'trainerA-active', 'managerA-active', 'managerAb-active',
            'directorA-active', 'admin-active', 'developer-active',
        ], $titles);
    }

    #[Test]
    public function manager_filtering_by_user_of_own_customer(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'user_id' => $authors['managerA']->id,
        ]);

        $this->assertEqualsCanonicalizing(['managerA-active', 'managerA-inactive'], $titles);
    }

    #[Test]
    public function manager_filtering_by_user_of_other_customer_returns_empty(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'user_id' => $authors['managerA2']->id,
        ]);

        $this->assertSame([], $titles);
    }

    #[Test]
    public function manager_filtering_by_multiple_users_keeps_scope(): void
    {
        $authors = $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'user_id' => [$authors['managerA']->id, $authors['managerA2']->id, $this->trainerB->id],
        ]);

        $this->assertEqualsCanonicalizing(['managerA-active', 'managerA-inactive'], $titles);
    }

    #[Test]
    public function manager_filtering_by_subscribed_admin_user_sees_only_active(): void
    {
        $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $this->subscribe($manager, $this->admin);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'user_id' => $this->admin->id,
        ]);

        $this->assertEqualsCanonicalizing(['admin-active'], $titles);
    }

    #[Test]
    public function manager_filtering_by_admin_user_without_subscription_returns_empty(): void
    {
        $this->hierarchyAuthors();
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);

        $titles = $this->titles([
            'role' => RoleNames::MANAGER->value,
            'subscriber_id' => $manager->id,
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA->id,
            'user_id' => $this->admin->id,
        ]);

        $this->assertSame([], $titles);
    }

    // ---------------------------------------------------------------- Director

    #[Test]
    public function director_sees_newsletters_from_managers_of_any_customer_in_the_tenant(): void
    {
        $this->hierarchyAuthors();
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
        ]);

        foreach (['managerA-active', 'managerA-inactive', 'managerA2-active', 'managerA2-inactive'] as $visible) {
            $this->assertContains($visible, $titles);
        }
        $this->assertNotContains('trainerB-active', $titles);
    }

    #[Test]
    public function director_sees_tenant_authors_active_and_inactive_and_active_from_subscribed_publishers(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $this->subscribe($director, $this->admin, $this->developer);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
        ]);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'trainerA-inactive', 'admin-active', 'developer-active'],
            $titles
        );
    }

    #[Test]
    public function director_without_subscriptions_sees_only_own_tenant(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
        ]);

        $this->assertEqualsCanonicalizing(['trainerA-active', 'trainerA-inactive'], $titles);
    }

    #[Test]
    public function director_filtering_inactive_does_not_leak_subscribed_active(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $this->subscribe($director, $this->admin);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
            'is_active' => false,
        ]);

        $this->assertEqualsCanonicalizing(['trainerA-inactive'], $titles);
    }

    #[Test]
    public function director_filtering_by_user_of_own_tenant(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->trainerA->id,
        ]);

        $this->assertEqualsCanonicalizing(['trainerA-active', 'trainerA-inactive'], $titles);
    }

    #[Test]
    public function director_filtering_by_user_of_other_tenant_returns_empty(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->trainerB->id,
        ]);

        $this->assertSame([], $titles);
    }

    #[Test]
    public function director_filtering_by_multiple_users_keeps_scope(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
            'user_id' => [$this->trainerA->id, $this->trainerB->id],
        ]);

        $this->assertEqualsCanonicalizing(['trainerA-active', 'trainerA-inactive'], $titles);
    }

    #[Test]
    public function director_filtering_by_subscribed_admin_user_sees_only_active(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $this->subscribe($director, $this->admin);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->admin->id,
        ]);

        $this->assertEqualsCanonicalizing(['admin-active'], $titles);
    }

    #[Test]
    public function director_filtering_by_admin_user_without_subscription_returns_empty(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $titles = $this->titles([
            'role' => RoleNames::DIRECTOR->value,
            'subscriber_id' => $director->id,
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->admin->id,
        ]);

        $this->assertSame([], $titles);
    }

    // ---------------------------------------------------------------- Admin / Developer

    #[Test]
    public function admin_and_developer_see_everything_without_filters(): void
    {
        foreach ([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value] as $role) {
            $this->assertCount(10, $this->titles(['role' => $role]));
        }
    }

    #[Test]
    public function admin_filters_by_is_active(): void
    {
        $inactive = $this->titles(['role' => RoleNames::ADMIN->value, 'is_active' => false]);

        $this->assertCount(5, $inactive);
        foreach ($inactive as $title) {
            $this->assertStringEndsWith('-inactive', $title);
        }
    }

    #[Test]
    public function admin_filters_by_tenant_id(): void
    {
        $titles = $this->titles(['role' => RoleNames::ADMIN->value, 'tenant_id' => $this->tenantB->id]);

        $this->assertEqualsCanonicalizing(['trainerB-active', 'trainerB-inactive'], $titles);
    }

    #[Test]
    public function admin_filters_by_customer_id(): void
    {
        $titles = $this->titles(['role' => RoleNames::ADMIN->value, 'customer_id' => $this->customerA->id]);

        $this->assertEqualsCanonicalizing(['trainerA-active', 'trainerA-inactive'], $titles);
    }

    #[Test]
    public function admin_filters_by_user_id_and_is_active_combined(): void
    {
        $titles = $this->titles([
            'role' => RoleNames::ADMIN->value,
            'user_id' => $this->trainerB->id,
            'is_active' => true,
        ]);

        $this->assertEqualsCanonicalizing(['trainerB-active'], $titles);
    }

    #[Test]
    public function unknown_role_is_not_handled(): void
    {
        $this->expectException(\UnhandledMatchError::class);

        $this->titles(['role' => 'Stranger']);
    }
}
