<?php

namespace Tests\Unit\Listener;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\Events\SubscriptionUserCreateEvent;
use App\Events\SubscriptionUserEnrollmentEvent;
use App\Events\SubscriptionUserUpdateEvent;
use App\Listeners\SubscriptionUserCreateListener;
use App\Listeners\SubscriptionUserEnrollmentListener;
use App\Listeners\SubscriptionUserUpdateListener;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cada Listener so delega o user para o metodo certo da Action de subscriptions.
 */
class SubscriptionUserListenersTest extends TestCase
{
    public static function listeners(): array
    {
        return [
            'create' => [SubscriptionUserCreateListener::class, SubscriptionUserCreateEvent::class, 'userCreate'],
            'update' => [SubscriptionUserUpdateListener::class, SubscriptionUserUpdateEvent::class, 'userUpdate'],
            'enrollment' => [SubscriptionUserEnrollmentListener::class, SubscriptionUserEnrollmentEvent::class, 'userEnrollment'],
        ];
    }

    #[Test]
    #[DataProvider('listeners')]
    public function it_delegates_the_user_to_the_matching_action_method(string $listener, string $event, string $method): void
    {
        $user = User::factory()->create();

        $action = Mockery::mock(SubscriptionManagementActionInterface::class);
        $action->shouldReceive($method)
            ->once()
            ->with(Mockery::on(fn (User $received) => $received->is($user)));

        (new $listener($action))->handle(new $event($user));
    }

    #[Test]
    #[DataProvider('listeners')]
    public function it_runs_in_the_background_and_only_after_the_commit(string $listener): void
    {
        $this->assertTrue(is_subclass_of($listener, ShouldQueue::class));
        $this->assertTrue(is_subclass_of($listener, ShouldHandleEventsAfterCommit::class));
    }

    #[Test]
    #[DataProvider('listeners')]
    public function it_is_resolved_from_the_container_with_the_real_action(string $listener): void
    {
        $this->assertInstanceOf($listener, app($listener));
    }

    #[Test]
    #[DataProvider('listeners')]
    public function the_event_carries_the_user(string $listener, string $event): void
    {
        $user = User::factory()->create();

        $this->assertTrue((new $event($user))->user->is($user));
    }
}
