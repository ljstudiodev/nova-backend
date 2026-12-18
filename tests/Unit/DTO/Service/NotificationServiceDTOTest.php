<?php

namespace DTO\Service;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NotificationServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_single_user_notifiable()
    {
        $user   = User::factory()->create();
        $action = Mockery::mock(NotificationActionInterface::class);

        $data = [
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
            'content'        => ['key' => 'value'],
        ];

        $dto = NotificationServiceDTO::fromArray($data);

        $this->assertEquals($data['userNotifiable'], $dto->userNotifiable);
        $this->assertEquals($data['channels'], $dto->channels);
        $this->assertEquals($data['actionClass'], $dto->actionClass);
        $this->assertEquals($data['content'], $dto->content);
    }

    #[Test]
    public function it_creates_dto_from_array_with_multiple_users_notifiable()
    {
        $users  = User::factory()->count(3)->create()->all();
        $action = Mockery::mock(NotificationActionInterface::class);

        $data = [
            'userNotifiable' => $users,
            'channels'       => [NotificationChannel::MAIL->value, NotificationChannel::DATABASE->value],
            'actionClass'    => $action,
            'content'        => ['key' => 'value'],
        ];

        $dto = NotificationServiceDTO::fromArray($data);

        $this->assertIsArray($dto->userNotifiable);
        $this->assertCount(3, $dto->userNotifiable);
        $this->assertEquals($data['channels'], $dto->channels);
    }

    #[Test]
    public function it_creates_dto_with_null_content()
    {
        $user   = User::factory()->create();
        $action = Mockery::mock(NotificationActionInterface::class);

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
        ]);

        $this->assertNull($dto->content);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $user   = User::factory()->create();
        $action = Mockery::mock(NotificationActionInterface::class);

        $data = [
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
            'content'        => ['key' => 'value'],
        ];

        $dto   = NotificationServiceDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->userNotifiable, $array['userNotifiable']);
        $this->assertEquals($dto->channels, $array['channels']);
        $this->assertEquals($dto->actionClass, $array['actionClass']);
        $this->assertEquals($dto->content, $array['content']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $user   = User::factory()->create();
        $action = Mockery::mock(NotificationActionInterface::class);

        $dto = NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => $action,
            'content'        => ['key' => 'value'],
        ]);

        $this->assertInstanceOf(User::class, $dto->userNotifiable);
        $this->assertIsArray($dto->channels);
        $this->assertInstanceOf(NotificationActionInterface::class, $dto->actionClass);
        $this->assertIsArray($dto->content);
    }
}
