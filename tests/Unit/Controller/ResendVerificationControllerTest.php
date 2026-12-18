<?php

namespace Controller;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResendVerificationControllerTest extends TestCase
{
    private const NEUTRAL_MESSAGE = 'If the email is registered and not verified, we will send a new link.';

    #[Test]
    public function it_sends_the_verification_email_to_an_unverified_user()
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => null]);

        $response = $this->postJson('/api/email/resend', ['email' => $user->email]);

        $response->assertOk()->assertJsonFragment(['message' => self::NEUTRAL_MESSAGE]);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    #[Test]
    public function it_does_not_send_anything_to_an_already_verified_user()
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->postJson('/api/email/resend', ['email' => $user->email])->assertOk();

        Notification::assertNothingSent();
    }

    #[Test]
    public function it_does_not_send_anything_for_an_unknown_email()
    {
        Notification::fake();

        $this->postJson('/api/email/resend', ['email' => 'nobody@test.com'])->assertOk();

        Notification::assertNothingSent();
    }

    #[Test]
    public function the_response_is_identical_for_unverified_verified_and_unknown_emails()
    {
        Notification::fake();
        $unverified = User::factory()->create(['email_verified_at' => null]);
        $verified   = User::factory()->create(['email_verified_at' => now()]);

        $responses = collect([$unverified->email, $verified->email, 'nobody@test.com'])
            ->map(fn (string $email) => $this->postJson('/api/email/resend', ['email' => $email]));

        $responses->each(fn ($response) => $response->assertOk());
        $this->assertCount(1, $responses->map(fn ($response) => $response->getContent())->unique());
    }

    #[Test]
    public function it_does_not_require_authentication()
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->postJson('/api/email/resend', ['email' => $user->email])->assertOk();
    }

    #[Test]
    public function it_validates_the_email_field()
    {
        $this->postJson('/api/email/resend', ['email' => 'not-an-email'])->assertUnprocessable();
        $this->postJson('/api/email/resend', ['email' => ''])->assertUnprocessable();
        $this->postJson('/api/email/resend', ['email' => ['a@a.com']])->assertUnprocessable();
        $this->postJson('/api/email/resend', ['email' => str_repeat('a', 250) . '@test.com'])->assertUnprocessable();
    }

    #[Test]
    public function the_resent_link_verifies_the_email_end_to_end()
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => null]);
        $link = null;

        $this->postJson('/api/email/resend', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$link) {
            $link = $notification->toMail($user)->actionUrl;
            return true;
        });

        $this->assertStringStartsWith(rtrim(config('app.frontend_url'), '/') . '/verify-email?', $link);

        parse_str(parse_url($link, PHP_URL_QUERY), $q);
        $this->assertSame(['id', 'hash', 'expires', 'signature'], array_keys($q));

        $apiUrl = route('verification.verify', ['id' => $q['id'], 'hash' => $q['hash']], true)
            . '?expires=' . $q['expires'] . '&signature=' . $q['signature'];

        $this->getJson($apiUrl)->assertOk();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
