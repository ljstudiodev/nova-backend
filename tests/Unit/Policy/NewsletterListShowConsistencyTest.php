<?php

namespace Policy;

use App\DTO\Repository\NewsletterRepositoryDTO;
use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Customer;
use App\Models\Newsletter;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\NewsletterPolicy;
use App\Repositories\Implementation\NewsletterRepository;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Guarda de consistência: o que o list devolve tem que ser exatamente o que o show libera.
 * NewsletterRepository::getNewsletters (escopo na query) e NewsletterPolicy::show (acesso por id)
 * implementam a mesma regra em dois lugares; este teste pega qualquer divergência entre eles.
 *
 * Premissas do modelo: todo usuário tem tenant; Manager sempre tem customer; Student/Trainer podem ou
 * não ter customer; Director/Admin nunca têm customer; Developer não segue regra de escopo.
 */
class NewsletterListShowConsistencyTest extends TestCase
{
    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Newsletter> */
    private array $newsletters = [];

    protected function setUp(): void
    {
        parent::setUp();

        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $customerA = Customer::factory()->create(['tenant_id' => $tenantA->id]);
        $customerA2 = Customer::factory()->create(['tenant_id' => $tenantA->id]);
        $customerB = Customer::factory()->create(['tenant_id' => $tenantB->id]);

        $this->users = [
            'admin' => $this->makeUser(RoleNames::ADMIN->value, $tenantA),
            'developer' => $this->makeUser(RoleNames::DEVELOPER->value, $tenantA),
            'directorA' => $this->makeUser(RoleNames::DIRECTOR->value, $tenantA),
            'directorB' => $this->makeUser(RoleNames::DIRECTOR->value, $tenantB),
            'managerA' => $this->makeUser(RoleNames::MANAGER->value, $tenantA, $customerA),
            'managerAb' => $this->makeUser(RoleNames::MANAGER->value, $tenantA, $customerA),
            'managerA2' => $this->makeUser(RoleNames::MANAGER->value, $tenantA, $customerA2),
            'managerB' => $this->makeUser(RoleNames::MANAGER->value, $tenantB, $customerB),
            'trainerA' => $this->makeUser(RoleNames::TRAINER->value, $tenantA, $customerA),
            'trainerA2' => $this->makeUser(RoleNames::TRAINER->value, $tenantA, $customerA2),
            'trainerANoCustomer' => $this->makeUser(RoleNames::TRAINER->value, $tenantA),
            'trainerB' => $this->makeUser(RoleNames::TRAINER->value, $tenantB, $customerB),
            'studentA' => $this->makeUser(RoleNames::STUDENT->value, $tenantA, $customerA),
            'studentANoCustomer' => $this->makeUser(RoleNames::STUDENT->value, $tenantA),
            'studentB' => $this->makeUser(RoleNames::STUDENT->value, $tenantB, $customerB),
        ];

        foreach ($this->users as $key => $author) {
            foreach ([true, false] as $active) {
                $name = $key . ($active ? '-active' : '-inactive');
                $this->newsletters[$name] = Newsletter::factory()->create([
                    'user_id' => $author->id,
                    'title' => $name,
                    'is_active' => $active,
                ]);
            }
        }

        $this->subscribeAlongTheHierarchy();
    }

    /**
     * Simula as subscriptions automaticas: todo usuario segue Admin/Developer, os Directors do seu tenant
     * e os Managers do seu customer. Visibilidade de terceiros depende só disso.
     */
    private function subscribeAlongTheHierarchy(): void
    {
        foreach ($this->users as $subscriberKey => $subscriber) {
            foreach ($this->users as $publisherKey => $publisher) {
                if ($subscriberKey === $publisherKey) {
                    continue;
                }

                $isGlobalPublisher = $publisher->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value]);
                $isTenantDirector = $publisher->hasRole(RoleNames::DIRECTOR->value)
                    && $subscriber->tenant_id !== null
                    && $publisher->tenant_id === $subscriber->tenant_id;
                $isCustomerManager = $publisher->hasRole(RoleNames::MANAGER->value)
                    && $subscriber->customer_id !== null
                    && $publisher->customer_id === $subscriber->customer_id;

                if ($isGlobalPublisher || $isTenantDirector || $isCustomerManager) {
                    Subscription::create([
                        'subscriber_id' => $subscriber->id,
                        'publisher_id' => $publisher->id,
                        'reason' => $isGlobalPublisher
                            ? SubscriptionReasons::ADMIN_GLOBAL->value
                            : SubscriptionReasons::INSTANCE_ADMIN->value,
                    ]);
                }
            }
        }
    }

    private function makeUser(string $roleName, Tenant $tenant, ?Customer $customer = null): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'api']);
        $user = User::factory()->create([
            // Admin nunca tem tenant (hierarquia de usuarios); Developer nao segue regra.
            'tenant_id' => $roleName === RoleNames::ADMIN->value ? null : $tenant->id,
            'customer_id' => $customer?->id,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    /** Monta o DTO do mesmo jeito que o NewsletterListRequest::prepareForValidation. */
    private function listAs(User $user): array
    {
        $role = $user->roles->first()->name;
        $isGlobal = in_array($role, [RoleNames::ADMIN->value, RoleNames::DEVELOPER->value], true);

        $dto = NewsletterRepositoryDTO::fromArray([
            'role' => $role,
            'subscriber_id' => $user->id,
            'perPage' => 'all',
            'user_id' => $role === RoleNames::TRAINER->value ? $user->id : null,
            'tenant_id' => $isGlobal ? null : $user->tenant_id,
            'customer_id' => $isGlobal ? null : $user->customer_id,
        ]);

        return app(NewsletterRepository::class)->getNewsletters($dto)->pluck('title')->all();
    }

    private function showableTitles(User $user): array
    {
        $policy = new NewsletterPolicy();

        return collect($this->newsletters)
            ->filter(fn (Newsletter $newsletter) => $policy->show($user, $newsletter->fresh('user')))
            ->keys()
            ->all();
    }

    #[Test]
    public function list_returns_exactly_what_show_allows_for_every_role(): void
    {
        foreach ($this->users as $key => $user) {
            if ($key === 'developer') {
                continue; // usuário único do sistema, fora das regras de escopo
            }

            $listed = $this->listAs($user);
            $allowed = $this->showableTitles($user);

            $this->assertEqualsCanonicalizing(
                $allowed,
                $listed,
                "list e show divergem para '{$key}'. " .
                'Só no list: [' . implode(', ', array_diff($listed, $allowed)) . ']. ' .
                'Só no show: [' . implode(', ', array_diff($allowed, $listed)) . '].'
            );
        }
    }

    #[Test]
    public function everything_listed_passes_show_for_the_developer(): void
    {
        $developer = $this->users['developer'];

        $this->assertEqualsCanonicalizing(array_keys($this->newsletters), $this->listAs($developer));
        $this->assertEqualsCanonicalizing(array_keys($this->newsletters), $this->showableTitles($developer));
    }

    #[Test]
    public function student_of_a_customer_never_reaches_another_customers_content_by_list_or_show(): void
    {
        $student = $this->users['studentA'];

        foreach (['managerA2-active', 'managerA2-inactive', 'managerB-active'] as $hidden) {
            $this->assertNotContains($hidden, $this->listAs($student));
            $this->assertNotContains($hidden, $this->showableTitles($student));
        }
    }

    #[Test]
    public function manager_sees_drafts_of_own_customer_but_not_of_directors_or_other_customers_by_list_and_show(): void
    {
        $manager = $this->users['managerA'];

        foreach (['managerA-inactive', 'managerAb-inactive', 'trainerA-inactive'] as $visible) {
            $this->assertContains($visible, $this->listAs($manager));
            $this->assertContains($visible, $this->showableTitles($manager));
        }

        foreach (['directorA-inactive', 'managerA2-inactive', 'managerA2-active'] as $hidden) {
            $this->assertNotContains($hidden, $this->listAs($manager));
            $this->assertNotContains($hidden, $this->showableTitles($manager));
        }
    }
}
