<?php

namespace Tests\Unit\Service;

use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Events\SubscriptionUserEnrollmentEvent;
use App\Events\SubscriptionUserUpdateEvent;
use App\Models\Customer;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Implementation\User\UserService;
use App\Validators\User\UserValidator;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Integracao do UserService com as subscriptions:
 * - o gatilho que decide quando a sincronizacao roda no update (customer, tenant ou role mudaram);
 * - o hard delete, que apaga as subscriptions dos dois lados antes do forceDelete, na mesma transacao.
 */
class UserServiceSubscriptionsTest extends TestCase
{
    private UserService $service;

    private Tenant $tenant;
    private Customer $customerOne;
    private Customer $customerTwo;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([SubscriptionUserUpdateEvent::class, SubscriptionUserEnrollmentEvent::class]);

        $this->service = new UserService(app(UserRepositoryInterface::class), new UserValidator());

        $this->tenant = Tenant::factory()->create();
        $this->customerOne = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->customerTwo = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    private function makeUser(string $role, ?Customer $customer = null): User
    {
        $user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $customer?->id,
        ]);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role, 'guard_name' => 'api']));

        return $user->fresh();
    }

    private function updatePayload(User $user, array $overrides = []): UserServiceDTO
    {
        return UserServiceDTO::fromArray(array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'user_doc' => $user->user_doc,
            'phone' => $user->phone,
            'role' => $user->getRoleNames()->first(),
            'customer_id' => $user->customer_id,
        ], $overrides));
    }

    private function assertUpdateEventDispatchedFor(User $user): void
    {
        Event::assertDispatched(
            SubscriptionUserUpdateEvent::class,
            fn (SubscriptionUserUpdateEvent $event) => $event->user->is($user)
        );
    }

    // ------------------------------------------------------------ Gatilho

    #[Test]
    public function it_dispatches_the_update_event_when_the_customer_changes(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->customerOne);

        $this->service->update($this->updatePayload($student, ['customer_id' => $this->customerTwo->id]), $student->id);

        $this->assertUpdateEventDispatchedFor($student);
    }

    #[Test]
    public function it_dispatches_the_update_event_when_the_role_changes(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->customerOne);

        $this->service->update($this->updatePayload($student, ['role' => RoleNames::TRAINER->value]), $student->id);

        $this->assertUpdateEventDispatchedFor($student);
    }

    #[Test]
    public function it_does_not_dispatch_the_update_event_when_only_the_name_changes(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->customerOne);

        $this->service->update($this->updatePayload($student, ['name' => 'Another Name']), $student->id);

        Event::assertNotDispatched(SubscriptionUserUpdateEvent::class);
    }

    #[Test]
    public function it_does_not_dispatch_the_update_event_when_the_same_customer_and_role_are_sent(): void
    {
        $manager = $this->makeUser(RoleNames::MANAGER->value, $this->customerOne);

        $this->service->update($this->updatePayload($manager), $manager->id);

        Event::assertNotDispatched(SubscriptionUserUpdateEvent::class);
    }

    #[Test]
    public function it_dispatches_only_the_enrollment_event_when_only_the_courses_change(): void
    {
        $student = $this->makeUser(RoleNames::STUDENT->value, $this->customerOne);

        $this->service->update($this->updatePayload($student, ['courses' => []]), $student->id);

        Event::assertDispatched(SubscriptionUserEnrollmentEvent::class);
        Event::assertNotDispatched(SubscriptionUserUpdateEvent::class);
    }

    // ---------------------------------------------------------- Hard delete

    #[Test]
    public function it_removes_the_subscriptions_on_both_sides_when_hard_deleting_a_user(): void
    {
        $user = $this->makeUser(RoleNames::MANAGER->value, $this->customerOne);
        $follower = $this->makeUser(RoleNames::STUDENT->value, $this->customerOne);
        $publisher = $this->makeUser(RoleNames::DIRECTOR->value);
        $bystanderFollower = $this->makeUser(RoleNames::STUDENT->value, $this->customerTwo);

        Subscription::factory()->create([
            'subscriber_id' => $follower->id,
            'publisher_id' => $user->id,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
        ]);
        Subscription::factory()->create([
            'subscriber_id' => $user->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
        ]);
        $unrelated = Subscription::factory()->create([
            'subscriber_id' => $bystanderFollower->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
        ]);
        $user->delete();

        $this->service->hardDelete($user->id);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('subscriptions', ['publisher_id' => $user->id]);
        $this->assertDatabaseMissing('subscriptions', ['subscriber_id' => $user->id]);
        $this->assertDatabaseHas('subscriptions', ['id' => $unrelated->id]);
    }

    #[Test]
    public function it_keeps_the_subscriptions_when_the_hard_delete_of_the_user_fails(): void
    {
        $user = $this->makeUser(RoleNames::STUDENT->value, $this->customerOne);
        $publisher = $this->makeUser(RoleNames::DIRECTOR->value);
        $subscription = Subscription::factory()->create([
            'subscriber_id' => $user->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::INSTANCE_ADMIN->value,
        ]);

        $repository = Mockery::mock(UserRepositoryInterface::class);
        $repository->shouldReceive('getOnlyTrashedUsers')->once()->andReturn($user);
        $repository->shouldReceive('hardDelete')->once()->andReturnUsing(function () use ($user) {
            // as subscriptions ja foram apagadas quando o forceDelete roda (e e isso que o rollback desfaz)
            $this->assertSame(0, Subscription::where('subscriber_id', $user->id)->count());

            throw new \RuntimeException('FK violation');
        });
        $service = new UserService($repository, new UserValidator());

        try {
            $service->hardDelete($user->id);
            $this->fail('A falha do hard delete devia ser propagada.');
        } catch (\RuntimeException $e) {
            $this->assertSame('FK violation', $e->getMessage());
        }

        // a transacao desfaz a limpeza: nada fica pela metade
        $this->assertDatabaseHas('subscriptions', ['id' => $subscription->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
