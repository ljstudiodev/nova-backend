<?php

namespace Tests\Feature;

use App\Enums\RoleNames;
use App\Events\SubscriptionUserCreateEvent;
use App\Models\SocialAccount;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    private const FRONTEND = 'http://frontend.test';

    private array $headers = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.frontend_url' => self::FRONTEND]);
        Event::fake([SubscriptionUserCreateEvent::class]);
        Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api']);
    }

    private function mockGoogleUser(string $id, string $email, bool $verified = true, string $name = 'Google User'): void
    {
        $googleUser = (new SocialiteUser())
            ->map(['id' => $id, 'name' => $name, 'email' => $email])
            ->setRaw(['email_verified' => $verified]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function codeFromRedirect($response): string
    {
        $response->assertRedirectContains(self::FRONTEND . '/auth/google/callback?code=');
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['code'];
    }

    #[Test]
    public function redirect_sends_the_browser_to_google(): void
    {
        $response = $this->get('/api/auth/google/redirect');

        $response->assertRedirectContains('accounts.google.com');
    }

    #[Test]
    public function existing_social_account_authenticates(): void
    {
        $user = User::factory()->create();
        SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-1', 'provider_email' => $user->email]);
        $this->mockGoogleUser('g-1', $user->email);

        $code = $this->codeFromRedirect($this->get('/api/auth/google/callback'));

        $this->postJson('/api/auth/google/exchange', ['code' => $code], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonStructure(['data' => ['access_token', 'token_type', 'expires_in']]);
    }

    #[Test]
    public function existing_email_is_linked_and_authenticated(): void
    {
        $user = User::factory()->unverified()->create();
        $this->mockGoogleUser('g-2', $user->email);

        $code = $this->codeFromRedirect($this->get('/api/auth/google/callback'));

        $this->postJson('/api/auth/google/exchange', ['code' => $code], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'authenticated');

        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-2']);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function code_is_single_use(): void
    {
        $user = User::factory()->create();
        $this->mockGoogleUser('g-3', $user->email);
        $code = $this->codeFromRedirect($this->get('/api/auth/google/callback'));

        $this->postJson('/api/auth/google/exchange', ['code' => $code], $this->headers)->assertOk();
        $this->postJson('/api/auth/google/exchange', ['code' => $code], $this->headers)->assertUnauthorized();
    }

    #[Test]
    public function unverified_google_email_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->mockGoogleUser('g-4', $user->email, false);

        $this->get('/api/auth/google/callback')
            ->assertRedirect(self::FRONTEND . '/auth/google/callback?error=email_not_verified');

        $this->assertDatabaseCount('social_accounts', 0);
    }

    #[Test]
    public function ambiguous_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'dup@example.com', 'user_doc' => '111']);
        User::factory()->create(['email' => 'dup@example.com', 'user_doc' => '222']);
        $this->mockGoogleUser('g-5', 'dup@example.com');

        $this->get('/api/auth/google/callback')
            ->assertRedirect(self::FRONTEND . '/auth/google/callback?error=ambiguous_account');
    }

    #[Test]
    public function access_denied_is_forwarded_to_the_frontend(): void
    {
        $this->get('/api/auth/google/callback?error=access_denied')
            ->assertRedirect(self::FRONTEND . '/auth/google/callback?error=access_denied');
    }

    #[Test]
    public function unknown_email_requires_registration_then_completes(): void
    {
        $tenant = Tenant::factory()->create();
        $this->mockGoogleUser('g-6', 'new@example.com', true, 'New Person');

        $code = $this->codeFromRedirect($this->get('/api/auth/google/callback'));

        $exchange = $this->postJson('/api/auth/google/exchange', ['code' => $code], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'registration_required')
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.name', 'New Person');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);

        $this->postJson('/api/auth/google/complete', [
            'registration_token' => $exchange->json('data.registration_token'),
            'user_doc' => '999.999.999-99',
            'tenant_id' => $tenant->id,
            'phone' => '5511999999999',
        ], $this->headers)
            ->assertOk()
            ->assertJsonStructure(['data' => ['access_token', 'token_type', 'expires_in']]);

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame(RoleNames::STUDENT->value, $user->getRoleNames()->first());
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider_id' => 'g-6']);
        Event::assertDispatched(SubscriptionUserCreateEvent::class);
    }

    #[Test]
    public function complete_requires_the_missing_data_and_a_valid_token(): void
    {
        $this->postJson('/api/auth/google/complete', ['registration_token' => 'x'], $this->headers)
            ->assertUnprocessable();

        $tenant = Tenant::factory()->create();
        $this->postJson('/api/auth/google/complete', [
            'registration_token' => 'invalid',
            'user_doc' => '123',
            'tenant_id' => $tenant->id,
        ], $this->headers)->assertUnauthorized();
    }
}
