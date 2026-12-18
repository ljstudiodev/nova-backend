<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\NotificationActionInterface;
use App\Actions\Implementation\NotificationActions\LoginNewDeviceAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\LoginNewDeviceNotification;
use App\Validators\Actions\LoginNewDeviceValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LoginNewDeviceActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Route::shouldReceive('has')->andReturn(true)->byDefault();
    }

    #[Test]
    public function it_executes_login_new_device_action()
    {
        $user = User::factory()->create();

        (new LoginNewDeviceAction(new LoginNewDeviceValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
                'ip_address' => '192.168.1.1',
            ]));

        Notification::assertSentTo($user, LoginNewDeviceNotification::class);
    }

    #[Test]
    public function it_executes_login_new_device_action_with_ipv6()
    {
        $user = User::factory()->create();

        (new LoginNewDeviceAction(new LoginNewDeviceValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
                'ip_address' => '2001:0db8:85a3:0000:0000:8a2e:0370:7334',
            ]));

        Notification::assertSentTo($user, LoginNewDeviceNotification::class);
    }

    #[Test]
    public function it_fails_without_action_url()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field is required.');

        (new LoginNewDeviceAction(new LoginNewDeviceValidator()))
            ->execute($this->makeDto($user, [
                'ip_address' => '192.168.1.1',
            ]));
    }

    #[Test]
    public function it_fails_when_action_url_is_not_a_valid_route()
    {
        $user = User::factory()->create();

        Route::shouldReceive('has')->with('nonexistent.route')->andReturn(false);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('action_url is not a valid route.');

        (new LoginNewDeviceAction(new LoginNewDeviceValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'nonexistent.route',
                'ip_address' => '192.168.1.1',
            ]));
    }

    #[Test]
    public function it_fails_without_ip_address()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The ip address field is required.');

        (new LoginNewDeviceAction(new LoginNewDeviceValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_when_ip_address_is_invalid()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The ip address field must be a valid IP address.');

        (new LoginNewDeviceAction(new LoginNewDeviceValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
                'ip_address' => 'not-an-ip',
            ]));
    }

    private function makeDto(User $user, array $content): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => $content,
        ]);
    }
}
