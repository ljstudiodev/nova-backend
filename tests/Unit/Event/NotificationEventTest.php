<?php

namespace Event;

use App\Actions\Implementation\NotificationActions\AccountActivationAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Events\NotificationEvent;
use App\Models\User;
use App\Validators\Actions\AccountActivationValidator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NotificationEventTest extends TestCase
{
    #[Test]
    public function it_creates_notification_event(){
        $event = new NotificationEvent([
            'userNotifiable' => new User(),
            'channels' => [NotificationChannel::DATABASE],
            'actionClass' => new AccountActivationAction(new AccountActivationValidator()),
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertInstanceOf(NotificationServiceDTO::class, $event->dto);
    }
}
