<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NotificationActions\NfseErrorAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\NfseErrorNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseErrorActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function dto(User $user, array $content): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => app(NfseErrorAction::class),
            'content' => $content,
        ]);
    }

    #[Test]
    public function it_sends_the_error_notification_to_the_user()
    {
        $user = User::factory()->create();

        (new NfseErrorAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse error',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'errorCode' => 'ERR_INVALID_DOC',
            'errorMessage' => 'CNPJ do tomador inválido',
        ]));

        Notification::assertSentTo($user, NfseErrorNotification::class);
    }

    #[Test]
    public function it_fails_when_error_message_is_missing()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        (new NfseErrorAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse error',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'errorCode' => 'ERR_INVALID_DOC',
        ]));

        Notification::assertNothingSent();
    }
}
