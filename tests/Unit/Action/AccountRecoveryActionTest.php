<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\NotificationActionInterface;
use App\Actions\Implementation\NotificationActions\AccountRecoveryAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\AccountRecoveryNotification;
use App\Validators\Actions\AccountRecoveryValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AccountRecoveryActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    #[Test]
    public function it_executes_account_recovery_action()
    {
        $user = User::factory()->create();

        (new AccountRecoveryAction(new AccountRecoveryValidator()))
            ->execute($this->makeDto($user, [
                'recovery_token' => 'recovery-token-abc',
                'action_url'     => 'https://front.test/reset-password?token=recovery-token-abc',
            ]));

        Notification::assertSentTo($user, AccountRecoveryNotification::class);
    }

    #[Test]
    public function it_fails_without_recovery_token()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The recovery token field is required.');

        (new AccountRecoveryAction(new AccountRecoveryValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'https://front.test/reset-password?token=recovery-token-abc',
            ]));
    }

    #[Test]
    public function it_fails_without_action_url()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field is required.');

        (new AccountRecoveryAction(new AccountRecoveryValidator()))
            ->execute($this->makeDto($user, [
                'recovery_token' => 'recovery-token-abc',
            ]));
    }

    #[Test]
    public function it_fails_when_action_url_is_not_a_valid_url()
    {
        $user = User::factory()->create();


        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field must be a valid URL.');

        (new AccountRecoveryAction(new AccountRecoveryValidator()))
            ->execute($this->makeDto($user, [
                'recovery_token' => 'recovery-token-abc',
                'action_url'     => 'nonexistent.route',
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
