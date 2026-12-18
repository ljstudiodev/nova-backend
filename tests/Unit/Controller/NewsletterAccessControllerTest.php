<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Customer;
use App\Models\Newsletter;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fluxo completo (request -> policy -> service -> repository) das regras de acesso
 * as newsletters, sem mocks: o que cada role enxerga e altera.
 */
class NewsletterAccessControllerTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Customer $customerA;
    private User $admin;
    private User $trainerA;
    private User $trainerB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();
        $this->customerA = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);

        $this->admin = $this->makeUser(RoleNames::ADMIN->value);
        $this->trainerA = $this->makeUser(RoleNames::TRAINER->value, $this->tenantA, $this->customerA);
        $this->trainerB = $this->makeUser(RoleNames::TRAINER->value, $this->tenantB);

        foreach (['admin' => $this->admin, 'trainerA' => $this->trainerA, 'trainerB' => $this->trainerB] as $prefix => $author) {
            $this->newsletter($author, true, "$prefix-active");
            $this->newsletter($author, false, "$prefix-inactive");
        }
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

    private function newsletter(User $author, bool $active, string $title): Newsletter
    {
        return Newsletter::factory()->create([
            'user_id' => $author->id,
            'is_active' => $active,
            'title' => $title,
        ]);
    }

    private function subscribe(User $subscriber, User ...$publishers): array
    {
        return array_map(fn (User $publisher) => Subscription::create([
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::USER_FOLLOW->value,
        ]), $publishers);
    }

    private function listTitles(User $user, string $query = ''): array
    {
        $response = $this->actingAs($user)->getJson('/api/newsletters/list?perPage=all' . $query, self::HEADERS);
        $response->assertOk();

        return collect($response->json('data'))->pluck('title')->all();
    }

    #[Test]
    public function student_lists_only_active_from_subscribed_publishers(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->trainerA, $this->admin);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'admin-active'],
            $this->listTitles($student)
        );
    }

    #[Test]
    public function student_without_subscriptions_lists_nothing(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);

        $this->assertSame([], $this->listTitles($student));
    }

    #[Test]
    public function student_stops_seeing_publisher_after_unsubscribing_and_sees_it_again_after_subscribing_again(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        [$subscription] = $this->subscribe($student, $this->admin);

        $this->assertEqualsCanonicalizing(['admin-active'], $this->listTitles($student));

        $subscription->delete();
        $this->assertSame([], $this->listTitles($student));

        // Sem soft delete nao ha restore: o user se inscreve de novo.
        $this->subscribe($student, $this->admin);
        $this->assertEqualsCanonicalizing(['admin-active'], $this->listTitles($student));
    }

    #[Test]
    public function student_cannot_override_scope_through_query_string(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->trainerA, $this->admin);

        $titles = $this->listTitles(
            $student,
            '&role=' . RoleNames::ADMIN->value . '&is_active=0&tenant_id=' . $this->tenantB->id . '&user_id=' . $this->trainerB->id
        );

        $this->assertEqualsCanonicalizing(['trainerA-active', 'admin-active'], $titles);
    }

    #[Test]
    public function manager_lists_own_customer_in_any_state_and_only_active_from_subscribed_admins(): void
    {
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $this->subscribe($manager, $this->admin);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'trainerA-inactive', 'admin-active'],
            $this->listTitles($manager)
        );
    }

    #[Test]
    public function manager_lists_only_active_from_subscribed_director(): void
    {
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $this->newsletter($director, true, 'directorA-active');
        $this->newsletter($director, false, 'directorA-inactive');
        $this->subscribe($manager, $director);

        $titles = $this->listTitles($manager);

        $this->assertContains('directorA-active', $titles);
        $this->assertNotContains('directorA-inactive', $titles);
    }

    #[Test]
    public function trainer_lists_own_and_active_from_subscribed_admins(): void
    {
        $this->subscribe($this->trainerA, $this->admin);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'trainerA-inactive', 'admin-active'],
            $this->listTitles($this->trainerA)
        );
    }

    #[Test]
    public function trainer_cannot_list_other_users_through_user_id_query(): void
    {
        $titles = $this->listTitles($this->trainerA, '&user_id=' . $this->trainerB->id . '&is_active=0');

        $this->assertEqualsCanonicalizing(['trainerA-inactive'], $titles);
    }

    #[Test]
    public function director_lists_own_tenant_and_active_from_subscribed_admins(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $this->subscribe($director, $this->admin);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'trainerA-inactive', 'admin-active'],
            $this->listTitles($director)
        );
    }

    #[Test]
    public function director_cannot_list_other_tenant_through_query_string(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $this->subscribe($director, $this->admin);

        $titles = $this->listTitles($director, '&tenant_id=' . $this->tenantB->id);

        $this->assertEqualsCanonicalizing(
            ['trainerA-active', 'trainerA-inactive', 'admin-active'],
            $titles
        );
    }

    #[Test]
    public function director_filtering_by_user_from_other_tenant_gets_empty_list(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);

        $this->assertSame([], $this->listTitles($director, '&user_id=' . $this->trainerB->id));
    }

    #[Test]
    public function admin_lists_everything_and_filters_by_tenant(): void
    {
        $this->assertCount(6, $this->listTitles($this->admin));
        $this->assertEqualsCanonicalizing(
            ['trainerB-active', 'trainerB-inactive'],
            $this->listTitles($this->admin, '&tenant_id=' . $this->tenantB->id)
        );
    }

    #[Test]
    public function student_cannot_show_inactive_newsletter(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $inactive = Newsletter::where('title', 'trainerA-inactive')->first();

        $this->actingAs($student)->getJson("/api/newsletters/{$inactive->id}", self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function student_cannot_show_active_newsletter_without_subscription(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $active = Newsletter::where('title', 'admin-active')->first();

        $this->actingAs($student)->getJson("/api/newsletters/{$active->id}", self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function student_cannot_show_inactive_newsletter_even_when_subscribed(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $this->subscribe($student, $this->trainerA);
        $inactive = Newsletter::where('title', 'trainerA-inactive')->first();

        $this->actingAs($student)->getJson("/api/newsletters/{$inactive->id}", self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function student_can_show_active_newsletter_from_subscribed_admin_and_loses_access_after_unsubscribing(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        [$subscription] = $this->subscribe($student, $this->admin);
        $active = Newsletter::where('title', 'admin-active')->first();

        $this->actingAs($student)->getJson("/api/newsletters/{$active->id}", self::HEADERS)
            ->assertOk();

        $subscription->delete();

        $this->actingAs($student)->getJson("/api/newsletters/{$active->id}", self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function student_can_show_active_newsletter_from_director_of_own_tenant(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $active = $this->newsletter($director, true, 'directorA-active');
        $this->subscribe($student, $director);

        $this->actingAs($student)->getJson("/api/newsletters/{$active->id}", self::HEADERS)
            ->assertOk();
    }

    #[Test]
    public function student_can_show_active_newsletter_from_manager_of_own_customer(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->tenantA, $this->customerA);
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->tenantA, $this->customerA);
        $active = $this->newsletter($manager, true, 'managerA-active');
        $this->subscribe($student, $manager);

        $this->actingAs($student)->getJson("/api/newsletters/{$active->id}", self::HEADERS)
            ->assertOk();
    }

    #[Test]
    public function trainer_cannot_show_other_trainer_newsletter(): void
    {
        $other = Newsletter::where('title', 'trainerB-active')->first();

        $this->actingAs($this->trainerA)->getJson("/api/newsletters/{$other->id}", self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function director_cannot_show_newsletter_from_other_tenant(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $other = Newsletter::where('title', 'trainerB-active')->first();

        $this->actingAs($director)->getJson("/api/newsletters/{$other->id}", self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function trainer_updates_own_newsletter_and_toggles_is_active(): void
    {
        $own = Newsletter::where('title', 'trainerA-inactive')->first();

        $this->actingAs($this->trainerA)->patchJson("/api/newsletters/{$own->id}", ['is_active' => true], self::HEADERS)
            ->assertOk();

        $this->assertTrue($own->refresh()->is_active);
        $this->assertEquals($this->trainerA->id, $own->user_id);
    }

    #[Test]
    public function trainer_cannot_update_other_newsletter(): void
    {
        $other = Newsletter::where('title', 'trainerB-active')->first();

        $this->actingAs($this->trainerA)->patchJson("/api/newsletters/{$other->id}", ['title' => 'hijack'], self::HEADERS)
            ->assertForbidden();

        $this->assertEquals('trainerB-active', $other->refresh()->title);
    }

    #[Test]
    public function trainer_cannot_transfer_newsletter_authorship(): void
    {
        $own = Newsletter::where('title', 'trainerA-active')->first();

        $this->actingAs($this->trainerA)->patchJson("/api/newsletters/{$own->id}", ['user_id' => $this->admin->id], self::HEADERS)
            ->assertStatus(422);

        $this->assertEquals($this->trainerA->id, $own->refresh()->user_id);
    }

    #[Test]
    public function admin_updates_any_newsletter(): void
    {
        $other = Newsletter::where('title', 'trainerB-active')->first();

        $this->actingAs($this->admin)->patchJson("/api/newsletters/{$other->id}", ['title' => 'moderated'], self::HEADERS)
            ->assertOk();

        $this->assertEquals('moderated', $other->refresh()->title);
    }

    #[Test]
    public function director_cannot_delete_newsletter_from_trainer_of_same_tenant(): void
    {
        $director = $this->makeUser(RoleNames::DIRECTOR->value, $this->tenantA);
        $trainerNewsletter = Newsletter::where('title', 'trainerA-active')->first();

        $this->actingAs($director)->deleteJson("/api/newsletters/{$trainerNewsletter->id}", [], self::HEADERS)
            ->assertForbidden();
    }

    #[Test]
    public function trainer_deletes_own_newsletter(): void
    {
        Queue::fake();
        $own = Newsletter::where('title', 'trainerA-active')->first();

        $this->actingAs($this->trainerA)->deleteJson("/api/newsletters/{$own->id}", [], self::HEADERS)
            ->assertNoContent();

        $this->assertSoftDeleted('newsletters', ['id' => $own->id]);
    }

    #[Test]
    public function trainer_creates_newsletter_as_himself_with_is_active(): void
    {
        $this->actingAs($this->trainerA)->postJson('/api/newsletters/create', [
            'user_id' => $this->admin->id,
            'title' => 'New one',
            'content' => 'content',
            'is_active' => true,
        ], self::HEADERS)->assertSuccessful();

        $this->assertDatabaseHas('newsletters', [
            'title' => 'New one',
            'user_id' => $this->trainerA->id,
            'is_active' => true,
        ]);
    }
}
