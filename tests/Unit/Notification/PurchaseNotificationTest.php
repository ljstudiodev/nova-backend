<?php

namespace Tests\Unit\Notification;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\User;
use App\Notifications\PurchaseNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PurchaseNotificationTest extends TestCase
{
    #[Test]
    public function it_returns_channels_from_dto()
    {
        $dto = $this->makeDto([NotificationChannel::MAIL->value]);

        $this->assertEquals([NotificationChannel::MAIL->value], (new PurchaseNotification($dto))->via());
    }

    #[Test]
    public function it_returns_multiple_channels_from_dto()
    {
        $channels = [NotificationChannel::MAIL->value, NotificationChannel::DATABASE->value];

        $this->assertEquals($channels, (new PurchaseNotification($this->makeDto($channels)))->via());
    }

    #[Test]
    public function it_returns_mail_message_instance()
    {
        $notification = new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertInstanceOf(MailMessage::class, $notification->toMail());
    }

    #[Test]
    public function it_implements_should_queue()
    {
        $notification = new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertInstanceOf(ShouldQueue::class, $notification);
    }

    #[Test]
    public function it_uses_the_correct_view_template()
    {
        $notification = new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertEquals('notifications.purchase', $notification->toMail()->view);
    }

    #[Test]
    public function it_passes_toarray_data_to_view()
    {
        $notification = new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertEquals($notification->toArray(), $notification->toMail()->viewData);
    }

    #[Test]
    public function it_attaches_danfe_pdf_to_mail_message()
    {
        $notification = new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $rawAttachments = $notification->toMail()->rawAttachments;

        $this->assertNotEmpty($rawAttachments);
        $this->assertEquals('danfe.pdf', $rawAttachments[0]['name']);
        $this->assertEquals('application/pdf', $rawAttachments[0]['options']['mime']);
    }

    #[Test]
    public function it_returns_correct_keys_in_array()
    {
        $result = (new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value])))->toArray();

        $this->assertArrayHasKey('action_url', $result);
        $this->assertArrayHasKey('purchase_value', $result);
    }

    #[Test]
    public function it_returns_correct_values_in_array()
    {
        $result = (new PurchaseNotification($this->makeDto([NotificationChannel::MAIL->value])))->toArray();

        $this->assertEquals('purchase/show', $result['action_url']);
        $this->assertEquals(199.99, $result['purchase_value']);
    }

    private function makeDto(array $channels): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels'       => $channels,
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => [
                'action_url'   => 'purchase/show',
                'danfe_binary' => '%PDF-binary-content',
                'purchase_value' => 199.99
            ],
        ]);
    }
}
