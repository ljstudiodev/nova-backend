<?php

namespace Event;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RegisteredEventTest extends TestCase
{
    #[Test]
    public function user_model_requires_email_verification()
    {
        $user = User::factory()->make(['email_verified_at' => null]);

        $this->assertInstanceOf(MustVerifyEmail::class, $user);
        $this->assertFalse($user->hasVerifiedEmail());
    }

    #[Test]
    public function it_carries_the_registered_user()
    {
        $user  = User::factory()->make();
        $event = new Registered($user);

        $this->assertSame($user, $event->user);
    }

    #[Test]
    public function send_email_verification_listener_is_registered_for_the_event()
    {
        Event::fake();
        Event::assertListening(Registered::class, SendEmailVerificationNotification::class);
    }

    #[Test]
    public function it_sends_the_verification_email_to_an_unverified_user()
    {
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => null]);

        event(new Registered($user));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    #[Test]
    public function it_does_not_send_the_verification_email_to_an_already_verified_user()
    {
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => now()]);

        event(new Registered($user));

        Notification::assertNotSentTo($user, VerifyEmail::class);
    }
}
