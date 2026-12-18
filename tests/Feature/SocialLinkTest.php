<?php

namespace Tests\Feature;

use App\Enums\RoleNames;
use App\Models\SocialAccount;
use App\Models\User;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SocialLinkTest extends TestCase
{
    private const FRONTEND = 'http://frontend.test';
    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.frontend_url' => self::FRONTEND]);
    }

    private function student(): User
    {
        return $this->authenticatedUser(RoleNames::STUDENT->value);
    }

    private function mockMicrosoftUser(string $id): void
    {
        $msUser = (new SocialiteUser())
            ->map(['id' => $id, 'name' => 'MS', 'email' => 'ms@corp.com'])
            ->setRaw(['mail' => 'ms@corp.com']);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($msUser);
        Socialite::shouldReceive('driver')->with('azure')->andReturn($provider);
    }

    /** Inicia o vínculo e devolve o state que o provider devolveria no callback. */
    private function startLink(User $user, string $provider = 'microsoft'): string
    {
        $url = $this->actingAs($user)
            ->postJson("/api/auth/$provider/link", [], self::HEADERS)
            ->assertOk()
            ->json('data.url');

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('state', $query);

        return $query['state'];
    }

    private function linkCode(string $state, string $provider = 'microsoft'): string
    {
        $response = $this->get("/api/auth/$provider/callback?code=abc&state=$state");
        $response->assertRedirectContains(self::FRONTEND . "/auth/$provider/callback?link_code=");
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['link_code'];
    }

    #[Test]
    public function link_requires_authentication(): void
    {
        $this->postJson('/api/auth/microsoft/link', [], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    #[Test]
    public function start_link_returns_the_provider_url_with_state(): void
    {
        $user = $this->student();

        $url = $this->actingAs($user)->postJson('/api/auth/google/link', [], self::HEADERS)->assertOk()->json('data.url');

        $this->assertStringContainsString('accounts.google.com', $url);
        $this->assertStringContainsString('state=', $url);
    }

    #[Test]
    public function logged_user_links_a_social_account(): void
    {
        $user = $this->student();
        $state = $this->startLink($user);
        $this->mockMicrosoftUser('m-10');
        $code = $this->linkCode($state);

        // o callback sozinho não vincula nada
        $this->assertDatabaseCount('social_accounts', 0);

        $this->actingAs($user)->postJson('/api/auth/microsoft/link/confirm', ['code' => $code], self::HEADERS)->assertOk();

        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'microsoft', 'provider_id' => 'm-10']);
    }

    #[Test]
    public function another_user_cannot_confirm_the_link(): void
    {
        $attacker = $this->student();
        $victim = $this->student();
        $state = $this->startLink($attacker);
        $this->mockMicrosoftUser('m-11');
        $code = $this->linkCode($state);

        $this->actingAs($victim)->postJson('/api/auth/microsoft/link/confirm', ['code' => $code], self::HEADERS)->assertForbidden();

        $this->assertDatabaseCount('social_accounts', 0);
    }

    #[Test]
    public function state_is_single_use_and_unknown_state_is_a_normal_login(): void
    {
        $user = $this->student();
        $state = $this->startLink($user);
        $this->mockMicrosoftUser('m-12');
        $this->linkCode($state);

        $this->get("/api/auth/microsoft/callback?code=abc&state=$state")
            ->assertRedirectContains(self::FRONTEND . '/auth/microsoft/callback?code=');
    }

    #[Test]
    public function account_linked_to_another_user_is_rejected(): void
    {
        $owner = $this->student();
        SocialAccount::create(['user_id' => $owner->id, 'provider' => 'microsoft', 'provider_id' => 'm-13']);
        $user = $this->student();
        $state = $this->startLink($user);
        $this->mockMicrosoftUser('m-13');

        $this->get("/api/auth/microsoft/callback?code=abc&state=$state")
            ->assertRedirect(self::FRONTEND . '/auth/microsoft/callback?error=account_already_linked');
    }

    #[Test]
    public function user_cannot_link_a_second_account_of_the_same_provider(): void
    {
        $user = $this->student();
        SocialAccount::create(['user_id' => $user->id, 'provider' => 'microsoft', 'provider_id' => 'm-old']);
        $state = $this->startLink($user);
        $this->mockMicrosoftUser('m-14');

        $this->get("/api/auth/microsoft/callback?code=abc&state=$state")
            ->assertRedirect(self::FRONTEND . '/auth/microsoft/callback?error=provider_already_linked');
    }

    #[Test]
    public function confirm_code_is_single_use(): void
    {
        $user = $this->student();
        $state = $this->startLink($user);
        $this->mockMicrosoftUser('m-15');
        $code = $this->linkCode($state);

        $this->actingAs($user)->postJson('/api/auth/microsoft/link/confirm', ['code' => $code], self::HEADERS)->assertOk();
        $this->actingAs($user)->postJson('/api/auth/microsoft/link/confirm', ['code' => $code], self::HEADERS)->assertUnauthorized();
    }
}
