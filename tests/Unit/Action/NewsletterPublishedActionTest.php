<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\NotificationActionInterface;
use App\Actions\Implementation\NotificationActions\NewsletterPublishedAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\Newsletter;
use App\Models\User;
use App\Notifications\NewsletterPublishedNotification;
use App\Validators\Actions\NewsletterPublishedValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterPublishedActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Route::shouldReceive('has')->andReturn(true)->byDefault();
    }

    #[Test]
    public function it_executes_newsletter_published_action()
    {
        $user       = User::factory()->create();
        $newsletter = Newsletter::factory()->create();

        (new NewsletterPublishedAction(new NewsletterPublishedValidator()))
            ->execute($this->makeDto($user, [
                'newsletter' => $newsletter,
                'action_url' => 'test.route',
            ]));

        Notification::assertSentTo($user, NewsletterPublishedNotification::class);
    }

    #[Test]
    public function it_fails_without_newsletter()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The newsletter field is required.');

        (new NewsletterPublishedAction(new NewsletterPublishedValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_when_newsletter_is_not_a_newsletter_instance()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('newsletter must be an instance of Newsletter.');

        (new NewsletterPublishedAction(new NewsletterPublishedValidator()))
            ->execute($this->makeDto($user, [
                'newsletter' => new \stdClass(),
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_without_action_url()
    {
        $user       = User::factory()->create();
        $newsletter = Newsletter::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field is required.');

        (new NewsletterPublishedAction(new NewsletterPublishedValidator()))
            ->execute($this->makeDto($user, [
                'newsletter' => $newsletter,
            ]));
    }

    #[Test]
    public function it_fails_when_action_url_is_not_a_valid_route()
    {
        $user       = User::factory()->create();
        $newsletter = Newsletter::factory()->create();

        Route::shouldReceive('has')->with('nonexistent.route')->andReturn(false);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('action_url is not a valid route.');

        (new NewsletterPublishedAction(new NewsletterPublishedValidator()))
            ->execute($this->makeDto($user, [
                'newsletter' => $newsletter,
                'action_url' => 'nonexistent.route',
            ]));
    }

    private function makeDto(User $user, array $content): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => $content,
        ]);
    }
}
