<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class SessionInvalidationOnPasswordChangeTest extends TestCase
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

    /**
     * Token the user got from a login that happened before the password change.
     */
    private function tokenIssuedMinutesAgo(User $user, int $minutes = 5): string
    {
        $this->travelTo(now()->subMinutes($minutes));
        $token = JWTAuth::fromUser($user);
        $this->travelBack();

        return $token;
    }

    private function withToken_(string $token): array
    {
        return array_merge($this->headers, ['Authorization' => 'Bearer ' . $token]);
    }

    /**
     * The JWT guard and the JWT singleton keep the user and the token of the previous
     * request in memory; a real client starts every request from scratch.
     */
    private function nextRequest(): void
    {
        $this->app['auth']->forgetGuards();

        foreach (['tymon.jwt', 'tymon.jwt.auth', 'tymon.jwt.parser'] as $abstract) {
            $this->app->forgetInstance($abstract);
        }
        JWTAuth::clearResolvedInstance('tymon.jwt.auth');
    }

    private function resetPasswordOf(User $user): void
    {
        $this->postJson('/api/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $this->headers)->assertOk();

        $this->nextRequest();
    }

    private function showUser(User $user, string $token)
    {
        $this->nextRequest();

        return $this->getJson('/api/users/' . $user->id, $this->withToken_($token));
    }

    #[Test]
    public function password_changed_at_is_set_when_the_password_changes()
    {
        $user = User::factory()->create();
        $this->assertNull($user->password_changed_at);

        $user->update(['password' => self::NEW_PASSWORD]);

        $this->assertNotNull($user->fresh()->password_changed_at);
    }

    #[Test]
    public function password_changed_at_is_not_touched_by_other_changes()
    {
        $user = User::factory()->create();

        $user->update(['name' => 'Another Name']);

        $this->assertNull($user->fresh()->password_changed_at);
    }

    #[Test]
    public function saving_the_same_password_again_does_not_touch_password_changed_at()
    {
        $user = User::factory()->create();
        $user->password = $user->password;
        $user->save();

        $this->assertNull($user->fresh()->password_changed_at);
    }

    #[Test]
    public function user_without_a_password_change_keeps_a_working_session()
    {
        $user = $this->authenticatedUser();
        $token = $this->tokenIssuedMinutesAgo($user);

        $this->showUser($user, $token)->assertOk();
    }

    #[Test]
    public function session_started_before_a_password_reset_is_rejected()
    {
        $user = $this->authenticatedUser();
        $token = $this->tokenIssuedMinutesAgo($user);

        $this->showUser($user, $token)->assertOk();

        $this->resetPasswordOf($user);

        $this->showUser($user, $token)->assertStatus(401);
    }

    #[Test]
    public function session_started_after_a_password_reset_works()
    {
        $user = $this->authenticatedUser();
        $this->resetPasswordOf($user);

        $token = JWTAuth::fromUser($user->fresh());

        $this->showUser($user, $token)->assertOk();
    }

    #[Test]
    public function session_started_before_a_password_reset_cannot_be_refreshed()
    {
        $user = $this->authenticatedUser();
        $token = $this->tokenIssuedMinutesAgo($user);

        $this->resetPasswordOf($user);

        $response = $this->postJson('/api/refresh', ['refresh' => true], $this->withToken_($token));

        $response->assertStatus(401);
        $this->assertFalse($response->headers->has('Authorization'));
    }

    #[Test]
    public function refreshed_token_keeps_the_original_login_time()
    {
        $user = $this->authenticatedUser();
        $token = $this->tokenIssuedMinutesAgo($user);

        $this->nextRequest();
        $refresh = $this->postJson('/api/refresh', ['refresh' => true], $this->withToken_($token));
        $refresh->assertOk();
        $refreshedToken = $refresh->json('data.access_token') ?? $refresh->json('access_token');
        $this->assertNotEmpty($refreshedToken);

        $this->resetPasswordOf($user);

        $this->showUser($user, $refreshedToken)->assertStatus(401);
    }

    #[Test]
    public function password_reset_does_not_affect_the_session_of_other_users()
    {
        $user = $this->authenticatedUser();
        $other = $this->authenticatedUser();
        $otherToken = $this->tokenIssuedMinutesAgo($other);

        $this->resetPasswordOf($user);

        $this->showUser($other, $otherToken)->assertOk();
    }

    #[Test]
    public function user_changing_own_password_through_update_is_logged_out()
    {
        $user = $this->authenticatedUser();
        $token = $this->tokenIssuedMinutesAgo($user);

        $this->nextRequest();
        $this->patchJson('/api/users/' . $user->id, [
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $this->withToken_($token))->assertOk();

        $this->showUser($user, $token)->assertStatus(401);
    }

    #[Test]
    public function admin_changing_another_users_password_logs_that_user_out_only()
    {
        $admin = $this->authenticatedUser();
        $target = $this->authenticatedUser();
        $adminToken = $this->tokenIssuedMinutesAgo($admin);
        $targetToken = $this->tokenIssuedMinutesAgo($target);

        $this->nextRequest();
        $this->patchJson('/api/users/' . $target->id, [
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ], $this->withToken_($adminToken))->assertOk();

        $this->showUser($target, $targetToken)->assertStatus(401);
        $this->showUser($admin, $adminToken)->assertOk();
    }

    #[Test]
    public function updating_other_data_keeps_the_session()
    {
        $user = $this->authenticatedUser();
        $token = $this->tokenIssuedMinutesAgo($user);

        $this->nextRequest();
        $this->patchJson('/api/users/' . $user->id, ['name' => 'Another Name'], $this->withToken_($token))
            ->assertOk();

        $this->assertNull($user->fresh()->password_changed_at);
        $this->showUser($user, $token)->assertOk();
    }
}
