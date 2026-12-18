<?php

namespace Service;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Services\Implementation\NotificationService;
use App\Validators\NotificationValidator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    #[Test]
    public function it_sends_given_notification()
    {
        $user = User::factory()->create();

        $action = Mockery::mock(NotificationActionInterface::class);
        $action->shouldReceive('execute')->once();

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
            'content'        => [],
        ]);

        $service = new NotificationService(new NotificationValidator());
        $service->send($dto);
    }

    #[Test]
    public function it_fails_send_when_user_notifiable_is_empty()
    {
        $action = Mockery::mock(NotificationActionInterface::class);
        $action->shouldNotReceive('execute');

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => [],
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
            'content'        => [],
        ]);

        $service = new NotificationService(new NotificationValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user notifiable field is required.');
        $service->send($dto);
    }

    #[Test]
    public function it_fails_send_when_user_notifiable_is_not_user_instance()
    {
        $action = Mockery::mock(NotificationActionInterface::class);
        $action->shouldNotReceive('execute');

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => [new \stdClass()],
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
            'content'        => [],
        ]);

        $service = new NotificationService(new NotificationValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('userNotifiable must be an instance of User.');
        $service->send($dto);
    }

    #[Test]
    public function it_fails_send_when_channels_is_empty()
    {
        $user = User::factory()->create();

        $action = Mockery::mock(NotificationActionInterface::class);
        $action->shouldNotReceive('execute');

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [],
            'actionClass'    => $action,
            'content'        => [],
        ]);

        $service = new NotificationService(new NotificationValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The channels field is required.');
        $service->send($dto);
    }

    #[Test]
    public function it_fails_send_with_invalid_channel()
    {
        $user = User::factory()->create();

        $action = Mockery::mock(NotificationActionInterface::class);
        $action->shouldNotReceive('execute');

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => ['invalid_channel'],
            'actionClass'    => $action,
            'content'        => [],
        ]);

        $service = new NotificationService(new NotificationValidator());

        $this->expectException(ValidationException::class);
        $service->send($dto);
    }
}
