<?php

namespace Tests\Unit\Notification;

use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Notifications\NfseCanceledNotification;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCanceledNotificationTest extends TestCase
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
        $notification = new NfseCanceledNotification($this->makeDto([]));

        $this->assertSame([NotificationChannel::MAIL->value], $notification->via());
    }

    #[Test]
    public function to_mail_uses_the_content_subject_and_the_canceled_view()
    {
        $notification = new NfseCanceledNotification($this->makeDto([
            'subject' => 'Sua nota fiscal foi cancelada',
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'numeroNfse' => '00001',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ]));

        $mail = $notification->toMail();

        $this->assertSame('Sua nota fiscal foi cancelada', $mail->subject);
        $this->assertSame('notifications.nfse-canceled', $mail->view);
    }

    #[Test]
    public function to_array_maps_the_expected_content_fields()
    {
        $notification = new NfseCanceledNotification($this->makeDto([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'numeroNfse' => '00001',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ]));

        $this->assertSame([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'numeroNfse' => '00001',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ], $notification->toArray());
    }
}
