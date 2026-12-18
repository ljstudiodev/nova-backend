<?php

namespace Tests\Feature;

use App\Enums\RoleNames;
use App\Events\SubscriptionUserCreateEvent;
use App\Models\SocialAccount;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MicrosoftAuthTest extends TestCase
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
        Event::fake([SubscriptionUserCreateEvent::class, Registered::class]);
        Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api']);
    }

    private function mockMicrosoftUser(string $id, ?string $mail, ?string $upn = null, string $name = 'MS User'): void
    {
        $msUser = (new SocialiteUser())
            ->map(['id' => $id, 'name' => $name, 'email' => $upn ?? $mail])
            ->setRaw(['mail' => $mail, 'userPrincipalName' => $upn ?? $mail]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($msUser);

        Socialite::shouldReceive('driver')->with('azure')->andReturn($provider);
    }

    private function codeFromRedirect($response): string
    {
        $response->assertRedirectContains(self::FRONTEND . '/auth/microsoft/callback?code=');
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['code'];
    }

    #[Test]
    public function redirect_sends_the_browser_to_microsoft(): void
    {
        $this->get('/api/auth/microsoft/redirect')->assertRedirectContains('login.microsoftonline.com');
    }

    #[Test]
    public function unknown_provider_is_not_routed(): void
    {
        $this->get('/api/auth/facebook/redirect')->assertNotFound();
    }

    #[Test]
    public function linked_account_authenticates(): void
    {
        $user = User::factory()->create();
        SocialAccount::create(['user_id' => $user->id, 'provider' => 'microsoft', 'provider_id' => 'm-1', 'provider_email' => $user->email]);
        $this->mockMicrosoftUser('m-1', 'whatever@corp.com');

        $code = $this->codeFromRedirect($this->get('/api/auth/microsoft/callback'));

        $this->postJson('/api/auth/microsoft/exchange', ['code' => $code], $this->headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'authenticated')
            ->assertJsonPath('data.user_id', $user->id);
    }

    #[Test]
    public function existing_email_is_never_linked_by_email(): void
    {
        $user = User::factory()->create();
        $this->mockMicrosoftUser('m-2', $user->email);

        $this->get('/api/auth/microsoft/callback')
            ->assertRedirect(self::FRONTEND . '/auth/microsoft/callback?error=account_exists');

        $this->assertDatabaseCount('social_accounts', 0);
    }

    #[Test]
    public function invalid_email_is_rejected(): void
    {
        $this->mockMicrosoftUser('m-3', null, 'user_live.com#EXT#');

        $this->get('/api/auth/microsoft/callback')
            ->assertRedirect(self::FRONTEND . '/auth/microsoft/callback?error=email_not_available');
    }

    #[Test]
    public function mail_is_preferred_over_user_principal_name(): void
    {
        $this->mockMicrosoftUser('m-4', 'real@corp.com', 'upn@tenant.onmicrosoft.com');

        $code = $this->codeFromRedirect($this->get('/api/auth/microsoft/callback'));

        $this->postJson('/api/auth/microsoft/exchange', ['code' => $code], $this->headers)
            ->assertJsonPath('data.status', 'registration_required')
            ->assertJsonPath('data.email', 'real@corp.com');
    }

    #[Test]
    public function new_user_completes_registration_with_unverified_email(): void
    {
        $tenant = Tenant::factory()->create();
        $this->mockMicrosoftUser('m-5', 'new@corp.com');

        $code = $this->codeFromRedirect($this->get('/api/auth/microsoft/callback'));
        $token = $this->postJson('/api/auth/microsoft/exchange', ['code' => $code], $this->headers)
            ->assertJsonPath('data.status', 'registration_required')
            ->json('data.registration_token');

        $this->postJson('/api/auth/microsoft/complete', [
            'registration_token' => $token,
            'user_doc' => '999.999.999-99',
            'tenant_id' => $tenant->id,
        ], $this->headers)
            ->assertOk()
            ->assertJsonStructure(['data' => ['access_token']]);

        $user = User::where('email', 'new@corp.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertSame(RoleNames::STUDENT->value, $user->getRoleNames()->first());
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'microsoft', 'provider_id' => 'm-5']);
        Event::assertDispatched(Registered::class);
        Event::assertDispatched(SubscriptionUserCreateEvent::class);
    }
}
