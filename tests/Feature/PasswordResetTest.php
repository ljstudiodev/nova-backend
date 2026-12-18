<?php

namespace Tests\Feature;

use App\Events\NotificationEvent;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class PasswordResetTest extends TestCase
{
    private const NEW_PASSWORD = 'NewPass123';

    private array $headers = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // .env.testing has no APP_KEY and the password broker needs one to hash reset tokens
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32))]);
    }

    private function resetPayload(User $user, string $token, array $override = []): array
    {
        return array_merge([
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $override);
    }

    private function authHeaders(User $user): array
    {
        return array_merge($this->headers, [
            'Authorization' => 'Bearer ' . JWTAuth::fromUser($user),
        ]);
    }

    #[Test]
    public function forgot_password_dispatches_recovery_notification_for_existing_user()
    {
        Event::fake([NotificationEvent::class]);
        $user = User::factory()->create();

        $response = $this->postJson('/api/forgot-password', ['email' => $user->email], $this->headers);

        $response->assertOk();
        Event::assertDispatched(NotificationEvent::class, function (NotificationEvent $event) use ($user) {
            $content = $event->dto->content;

            return $event->dto->userNotifiable->is($user)
                && !empty($content['recovery_token'])
                && str_contains($content['action_url'], '/reset-password?token=' . $content['recovery_token'])
                && str_contains($content['action_url'], 'email=' . urlencode($user->email));
        });
    }

    #[Test]
    public function forgot_password_answers_the_same_for_unknown_email_and_sends_nothing()
    {
        Event::fake([NotificationEvent::class]);

        $response = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'], $this->headers);

        $response->assertOk();
        $response->assertJsonFragment(['message' => "If the email is registered, we will send a link."]);
        Event::assertNotDispatched(NotificationEvent::class);
    }

    #[Test]
    public function forgot_password_requires_a_valid_email()
    {
        $this->postJson('/api/forgot-password', ['email' => 'not-an-email'], $this->headers)
            ->assertStatus(422);
    }

    #[Test]
    public function forgot_password_prohibits_token_and_password()
    {
        $user = User::factory()->create();

        $this->postJson('/api/forgot-password', [
            'email' => $user->email,
            'token' => 'abc',
            'password' => self::NEW_PASSWORD,
        ], $this->headers)->assertStatus(422);
    }

    #[Test]
    public function reset_password_changes_the_password()
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->postJson('/api/reset-password', $this->resetPayload($user, $token), $this->headers);

        $response->assertOk();
        $response->assertJsonFragment(['message' => 'Password reset successfully.']);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    #[Test]
    public function reset_password_token_cannot_be_used_twice()
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->resetPayload($user, $token), $this->headers)->assertOk();

        $this->postJson('/api/reset-password', $this->resetPayload($user, $token, [
            'password' => 'AnotherPass123',
            'password_confirmation' => 'AnotherPass123',
        ]), $this->headers)->assertStatus(422);

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    #[Test]
    public function reset_password_rejects_invalid_token()
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $response = $this->postJson('/api/reset-password', $this->resetPayload($user, 'invalid-token'), $this->headers);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'Invalid or expired token.']);
        $this->assertSame($oldHash, $user->fresh()->password);
    }

    #[Test]
    public function reset_password_rejects_expired_token()
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->travel(61)->minutes();

        $this->postJson('/api/reset-password', $this->resetPayload($user, $token), $this->headers)
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Invalid or expired token.']);
    }

    #[Test]
    public function reset_password_gives_the_same_error_for_unknown_email()
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->resetPayload($user, $token, [
            'email' => 'nobody@example.com',
        ]), $this->headers)
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Invalid or expired token.']);
    }

    #[Test]
    public function reset_password_rejects_token_issued_to_another_user()
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $token = Password::createToken($owner);

        $this->postJson('/api/reset-password', $this->resetPayload($other, $token), $this->headers)
            ->assertStatus(422);

        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $other->fresh()->password));
    }

    #[Test]
    public function reset_password_requires_matching_confirmation()
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->resetPayload($user, $token, [
            'password_confirmation' => 'DifferentPass123',
        ]), $this->headers)->assertStatus(422);
    }

    #[Test]
    public function reset_password_requires_minimum_length()
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', $this->resetPayload($user, $token, [
            'password' => 'short',
            'password_confirmation' => 'short',
        ]), $this->headers)->assertStatus(422);
    }

    #[Test]
    public function reset_password_requires_all_fields()
    {
        $this->postJson('/api/reset-password', ['email' => 'user@example.com'], $this->headers)
            ->assertStatus(422);
    }

    #[Test]
    public function updating_password_requires_confirmation()
    {
        $user = $this->authenticatedUser();

        $this->patchJson('/api/users/' . $user->id, [
            'password' => self::NEW_PASSWORD,
        ], $this->authHeaders($user))->assertStatus(422);
    }
}
