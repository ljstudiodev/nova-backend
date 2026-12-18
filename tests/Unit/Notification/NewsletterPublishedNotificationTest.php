<?php

namespace Tests\Unit\Notification;

use App\Actions\Contracts\NotificationActionInterface;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\Newsletter;
use App\Models\User;
use App\Notifications\NewsletterPublishedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterPublishedNotificationTest extends TestCase
{
    #[Test]
    public function it_returns_channels_from_dto()
    {
        $dto = $this->makeDto([NotificationChannel::MAIL->value]);

        $this->assertEquals([NotificationChannel::MAIL->value], (new NewsletterPublishedNotification($dto))->via());
    }

    #[Test]
    public function it_returns_multiple_channels_from_dto()
    {
        $channels = [NotificationChannel::MAIL->value, NotificationChannel::DATABASE->value];

        $this->assertEquals($channels, (new NewsletterPublishedNotification($this->makeDto($channels)))->via());
    }

    #[Test]
    public function it_returns_mail_message_instance()
    {
        $notification = new NewsletterPublishedNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertInstanceOf(MailMessage::class, $notification->toMail());
    }

    #[Test]
    public function it_implements_should_queue()
    {
        $notification = new NewsletterPublishedNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertInstanceOf(ShouldQueue::class, $notification);
    }

    #[Test]
    public function it_uses_the_correct_view_template()
    {
        $notification = new NewsletterPublishedNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertEquals('notifications.newsletter-published', $notification->toMail()->view);
    }

    #[Test]
    public function it_passes_toarray_data_to_view()
    {
        $notification = new NewsletterPublishedNotification($this->makeDto([NotificationChannel::MAIL->value]));

        $this->assertEquals($notification->toArray(), $notification->toMail()->viewData);
    }

    #[Test]
    public function it_returns_correct_keys_in_array()
    {
        $result = (new NewsletterPublishedNotification($this->makeDto([NotificationChannel::MAIL->value])))->toArray();

        $this->assertArrayHasKey('action_url', $result);
        $this->assertArrayHasKey('newsletter', $result);
    }

    #[Test]
    public function it_returns_correct_values_in_array()
    {
        $newsletter = Newsletter::factory()->create();
        $dto        = NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => ['action_url' => 'newsletter/show', 'newsletter' => $newsletter],
        ]);

        $result = (new NewsletterPublishedNotification($dto))->toArray();

        $this->assertEquals('newsletter/show', $result['action_url']);
        $this->assertInstanceOf(Newsletter::class, $result['newsletter']);
        $this->assertEquals($newsletter->id, $result['newsletter']->id);
    }

    private function makeDto(array $channels): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => User::factory()->create(),
            'channels'       => $channels,
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => ['action_url' => 'newsletter/show', 'newsletter' => Newsletter::factory()->create()],
        ]);
    }
}
