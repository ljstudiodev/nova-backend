<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NotificationActions\NfseDocReadyAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\NfseDocReadyNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseDocReadyActionTest extends TestCase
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
            'actionClass' => app(NfseDocReadyAction::class),
            'content' => $content,
        ]);
    }

    #[Test]
    public function it_sends_the_doc_ready_notification_to_the_user()
    {
        $user = User::factory()->create();

        (new NfseDocReadyAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse documents_ready',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'nfse_binary' => '%PDF-1.4 fake',
        ]));

        Notification::assertSentTo($user, NfseDocReadyNotification::class);
    }

    #[Test]
    public function it_fails_when_binary_is_not_a_valid_pdf()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        (new NfseDocReadyAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse documents_ready',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'nfse_binary' => 'not a pdf',
        ]));

        Notification::assertNothingSent();
    }
}
