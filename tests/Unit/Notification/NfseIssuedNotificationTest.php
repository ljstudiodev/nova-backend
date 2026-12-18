<?php

namespace Tests\Unit\Notification;

use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Notifications\NfseIssuedNotification;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseIssuedNotificationTest extends TestCase
{
    private function makeDto(array $content): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => \App\Models\User::factory()->make(),
            'channels' => [NotificationChannel::MAIL->value],
            'actionClass' => Mockery::mock(\App\Actions\Contracts\NotificationActionInterface::class),
            'content' => $content,
        ]);
    }

    #[Test]
    public function via_returns_the_dto_channels()
    {
        $notification = new NfseIssuedNotification($this->makeDto([]));

        $this->assertSame([NotificationChannel::MAIL->value], $notification->via());
    }

    #[Test]
    public function to_mail_uses_the_content_subject_and_the_issued_view()
    {
        $notification = new NfseIssuedNotification($this->makeDto([
            'subject' => 'Sua nota fiscal foi emitida',
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]));

        $mail = $notification->toMail();

        $this->assertSame('Sua nota fiscal foi emitida', $mail->subject);
        $this->assertSame('notifications.nfse-issued', $mail->view);
    }

    #[Test]
    public function to_array_maps_the_expected_content_fields()
    {
        $notification = new NfseIssuedNotification($this->makeDto([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]));

        $this->assertSame([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ], $notification->toArray());
    }
}
