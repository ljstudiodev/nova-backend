<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NotificationActions\NfseCanceledAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\NfseCanceledNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCanceledActionTest extends TestCase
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
            'actionClass' => app(NfseCanceledAction::class),
            'content' => $content,
        ]);
    }

    #[Test]
    public function it_sends_the_canceled_notification_to_the_user()
    {
        $user = User::factory()->create();

        (new NfseCanceledAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse canceled',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'numeroNfse' => '00001',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ]));

        Notification::assertSentTo($user, NfseCanceledNotification::class);
    }

    #[Test]
    public function it_fails_when_canceled_at_is_missing()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        (new NfseCanceledAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse canceled',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'numeroNfse' => '00001',
        ]));

        Notification::assertNothingSent();
    }
}
