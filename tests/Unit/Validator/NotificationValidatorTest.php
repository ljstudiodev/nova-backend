<?php

namespace Tests\Unit\Validator;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Validators\NotificationValidator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NotificationValidatorTest extends TestCase
{
    #[Test]
    public function it_passes_for_a_well_formed_dto_with_single_user()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => Mockery::mock(NotificationActionInterface::class),
            'content' => ['key' => 'value'],
        ]);

        (new NotificationValidator())->validate($dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_passes_for_multiple_users_notifiable()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->count(2)->create()->all(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => Mockery::mock(NotificationActionInterface::class),
        ]);

        (new NotificationValidator())->validate($dto);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_when_channel_is_not_a_valid_enum_value()
    {
        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels' => ['carrier-pigeon'],
            'actionClass' => Mockery::mock(NotificationActionInterface::class),
        ]);

        $this->expectException(ValidationException::class);
        (new NotificationValidator())->validate($dto);
    }
}
