<?php

namespace Tests\Unit\Listener;

use App\Actions\Implementation\NotificationActions\AccountActivationAction;
use App\Enums\NotificationChannel;
use App\Events\NotificationEvent;
use App\Listeners\NotificationListener;
use App\Models\User;
use App\Services\Contracts\NotificationServiceInterface;
use App\Validators\Actions\AccountActivationValidator;
use Illuminate\Contracts\Queue\ShouldQueue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NotificationListenerTest extends TestCase
{
    #[Test]
    public function it_implements_should_queue()
    {
        $service  = \Mockery::mock(NotificationServiceInterface::class);
        $listener = new NotificationListener($service);

        $this->assertInstanceOf(ShouldQueue::class, $listener);
    }

    #[Test]
    public function it_creates_activity_via_listener()
    {
        $data = [
            'userNotifiable' => new User(),
            'channels' => [NotificationChannel::DATABASE],
            'actionClass' => new AccountActivationAction(new AccountActivationValidator()),
            'ip_address' => '127.0.0.1',
        ];

        $service = \Mockery::mock(NotificationServiceInterface::class);
        $service->shouldReceive('send')->once();

        $event = new NotificationEvent($data);
        $listener = new NotificationListener($service);

        $listener->handle($event);
    }
}
