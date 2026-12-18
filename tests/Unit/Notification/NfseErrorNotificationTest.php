<?php

namespace Tests\Unit\Notification;

use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Notifications\NfseErrorNotification;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseErrorNotificationTest extends TestCase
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
        $notification = new NfseErrorNotification($this->makeDto([]));

        $this->assertSame([NotificationChannel::MAIL->value], $notification->via());
    }

    #[Test]
    public function to_mail_uses_the_content_subject_and_the_error_view()
    {
        $notification = new NfseErrorNotification($this->makeDto([
            'subject' => 'Problema na emissão da nota fiscal',
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'errorCode' => 'ERR_001',
            'errorMessage' => 'CNPJ inválido',
        ]));

        $mail = $notification->toMail();

        $this->assertSame('Problema na emissão da nota fiscal', $mail->subject);
        $this->assertSame('notifications.nfse-error', $mail->view);
    }

    #[Test]
    public function to_array_maps_the_expected_content_fields()
    {
        $notification = new NfseErrorNotification($this->makeDto([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'errorCode' => 'ERR_001',
            'errorMessage' => 'CNPJ inválido',
        ]));

        $this->assertSame([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'errorCode' => 'ERR_001',
            'errorMessage' => 'CNPJ inválido',
        ], $notification->toArray());
    }
}
