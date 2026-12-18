<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\NotificationActionInterface;
use App\Actions\Implementation\NotificationActions\AccountActivationAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\AccountActivationNotification;
use App\Validators\Actions\AccountActivationValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountActivationActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Route::shouldReceive('has')->andReturn(true)->byDefault();
    }

    #[Test]
    public function it_executes_account_activation_action()
    {
        $user = User::factory()->create();

        (new AccountActivationAction(new AccountActivationValidator()))
            ->execute($this->makeDto($user, [
                'activation_token' => 'token-abc',
                'action_url'       => 'test.route',
            ]));

        Notification::assertSentTo($user, AccountActivationNotification::class);
    }

    #[Test]
    public function it_fails_without_activation_token()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The activation token field is required.');

        (new AccountActivationAction(new AccountActivationValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_when_activation_token_is_not_a_string()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The activation token field must be a string.');

        (new AccountActivationAction(new AccountActivationValidator()))
            ->execute($this->makeDto($user, [
                'activation_token' => 12345,
                'action_url'       => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_without_action_url()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field is required.');

        (new AccountActivationAction(new AccountActivationValidator()))
            ->execute($this->makeDto($user, [
                'activation_token' => 'token-abc',
            ]));
    }

    #[Test]
    public function it_fails_when_action_url_is_not_a_valid_route()
    {
        $user = User::factory()->create();

        Route::shouldReceive('has')->with('nonexistent.route')->andReturn(false);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('action_url is not a valid route.');

        (new AccountActivationAction(new AccountActivationValidator()))
            ->execute($this->makeDto($user, [
                'activation_token' => 'token-abc',
                'action_url'       => 'nonexistent.route',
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
