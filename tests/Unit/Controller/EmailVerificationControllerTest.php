<?php

namespace Controller;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EmailVerificationControllerTest extends TestCase
{
    private function signedUrl(User $user, ?string $hash = null, $expiration = null): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            $expiration ?? now()->addMinutes(60),
            ['id' => $user->id, 'hash' => $hash ?? sha1($user->getEmailForVerification())]
        );
    }

    #[Test]
    public function it_verifies_the_email_with_a_valid_signed_link()
    {
        Event::fake([Verified::class]);
        $user = User::factory()->create(['email_verified_at' => null]);

        $response = $this->getJson($this->signedUrl($user));

        $response->assertOk()->assertJsonFragment(['message' => 'Email verified successfully.']);
        $this->assertNotNull($user->fresh()->email_verified_at);
        Event::assertDispatchedTimes(Verified::class, 1);
    }

    #[Test]
    public function it_returns_ok_without_changes_when_the_email_is_already_verified()
    {
        Event::fake([Verified::class]);
        $verifiedAt = now()->subDay()->startOfSecond();
        $user = User::factory()->create(['email_verified_at' => $verifiedAt]);

        $this->getJson($this->signedUrl($user))->assertOk();

        $this->assertTrue($user->fresh()->email_verified_at->equalTo($verifiedAt));
        Event::assertNotDispatched(Verified::class);
    }

    #[Test]
    public function it_does_not_require_authentication()
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->getJson($this->signedUrl($user))->assertOk();
    }

    #[Test]
    public function it_rejects_a_link_without_signature()
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $url = route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->getJson($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    #[Test]
    public function it_rejects_a_tampered_signed_link()
    {
        $user  = User::factory()->create(['email_verified_at' => null]);
        $other = User::factory()->create(['email_verified_at' => null]);

        $tampered = str_replace("/verify/{$user->id}/", "/verify/{$other->id}/", $this->signedUrl($user));

        $this->getJson($tampered)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($other->fresh()->email_verified_at);
    }

    #[Test]
    public function it_rejects_an_expired_link()
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->getJson($this->signedUrl($user, null, now()->subMinute()))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    #[Test]
    public function it_rejects_a_validly_signed_link_with_the_wrong_hash()
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->getJson($this->signedUrl($user, sha1('another@email.com')))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    #[Test]
    public function it_returns_not_found_for_an_unknown_user()
    {
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => 999999, 'hash' => sha1('x@x.com')]);

        $this->getJson($url)->assertNotFound();
    }

    private function emailLink(User $user): string
    {
        $link = null;

        Notification::fake();
        $user->sendEmailVerificationNotification();
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$link) {
            $link = $notification->toMail($user)->actionUrl;
            return true;
        });

        return $link;
    }

    /** Reproduz o que a tela /verify-email do front faz: repassa os parametros para a API. */
    private function apiUrlFromFrontendLink(string $link): string
    {
        parse_str(parse_url($link, PHP_URL_QUERY), $q);

        return route('verification.verify', ['id' => $q['id'], 'hash' => $q['hash']], true)
            . '?expires=' . $q['expires'] . '&signature=' . $q['signature'];
    }

    #[Test]
    public function the_email_link_points_to_the_frontend_with_the_four_params_in_order()
    {
        config(['app.frontend_url' => 'https://front.example.com/']);
        $user = User::factory()->create(['email_verified_at' => null]);

        $link = $this->emailLink($user);

        $this->assertStringStartsWith('https://front.example.com/verify-email?', $link);
        parse_str(parse_url($link, PHP_URL_QUERY), $q);
        $this->assertSame(['id', 'hash', 'expires', 'signature'], array_keys($q));
        $this->assertSame((string) $user->id, $q['id']);
        $this->assertSame(sha1($user->getEmailForVerification()), $q['hash']);
        $this->assertNotEmpty($q['expires']);
        $this->assertNotEmpty($q['signature']);
    }

    #[Test]
    public function the_signature_in_the_email_link_is_accepted_by_the_api()
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->getJson($this->apiUrlFromFrontendLink($this->emailLink($user)))->assertOk();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function a_tampered_email_link_is_rejected_with_403()
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $url  = $this->apiUrlFromFrontendLink($this->emailLink($user));

        $this->getJson(preg_replace('/signature=(.)/', 'signature=x$1', $url, 1))->assertForbidden();
        $this->getJson(preg_replace('/expires=\d+/', 'expires=' . (time() + 999999), $url, 1))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    #[Test]
    public function an_expired_email_link_is_rejected_with_403()
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $url  = $this->apiUrlFromFrontendLink($this->emailLink($user));

        $this->travel(config('auth.verification.expire', 60) + 1)->minutes();

        $this->getJson($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }
}
