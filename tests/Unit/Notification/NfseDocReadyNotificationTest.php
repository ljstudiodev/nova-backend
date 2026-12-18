<?php

namespace Tests\Unit\Notification;

use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Notifications\NfseDocReadyNotification;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseDocReadyNotificationTest extends TestCase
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
        $notification = new NfseDocReadyNotification($this->makeDto([]));

        $this->assertSame([NotificationChannel::MAIL->value], $notification->via());
    }

    #[Test]
    public function to_mail_uses_the_content_subject_and_the_doc_ready_view()
    {
        $notification = new NfseDocReadyNotification($this->makeDto([
            'subject' => 'Documento da nota fiscal disponível',
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'nfse_binary' => '%PDF-1.4 fake binary',
        ]));

        $mail = $notification->toMail();

        $this->assertSame('Documento da nota fiscal disponível', $mail->subject);
        $this->assertSame('notifications.nfse-doc-ready', $mail->view);
    }

    #[Test]
    public function to_mail_attaches_the_pdf_binary()
    {
        $notification = new NfseDocReadyNotification($this->makeDto([
            'subject' => 'Documento da nota fiscal disponível',
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
            'nfse_binary' => '%PDF-1.4 fake binary',
        ]));

        $mail = $notification->toMail();

        $this->assertCount(1, $mail->rawAttachments);
        $this->assertSame('%PDF-1.4 fake binary', $mail->rawAttachments[0]['data']);
        $this->assertSame('nfse.pdf', $mail->rawAttachments[0]['name']);
        $this->assertSame('application/pdf', $mail->rawAttachments[0]['options']['mime']);
    }

    #[Test]
    public function to_array_maps_the_expected_content_fields()
    {
        $notification = new NfseDocReadyNotification($this->makeDto([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
        ]));

        $this->assertSame([
            'action_url' => 'https://example.com',
            'nfse_value' => 5000,
        ], $notification->toArray());
    }
}
