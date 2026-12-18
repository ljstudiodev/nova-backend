<?php

namespace Tests\Unit\Action;

use App\Actions\Implementation\NotificationActions\NfseIssuedAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\NfseIssuedNotification;
use App\Validators\Nfe\NfseNotificationValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseIssuedActionTest extends TestCase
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
            'actionClass' => app(NfseIssuedAction::class),
            'content' => $content,
        ]);
    }

    #[Test]
    public function it_sends_the_issued_notification_to_the_user()
    {
        $user = User::factory()->create();

        (new NfseIssuedAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse issued',
            'action_url' => 'https://example.com/payments/tx_1',
            'nfse_value' => 5000,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]));

        Notification::assertSentTo($user, NfseIssuedNotification::class);
    }

    #[Test]
    public function it_fails_when_content_is_missing_required_fields()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);

        (new NfseIssuedAction(new NfseNotificationValidator()))->execute($this->dto($user, [
            'subject' => 'Nfse issued',
        ]));

        Notification::assertNothingSent();
    }
}
