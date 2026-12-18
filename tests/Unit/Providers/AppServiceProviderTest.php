<?php

namespace Tests\Unit\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    private function requestFromIp(string $ip, ?object $user = null): Request
    {
        $request = Request::create('/test', 'GET', [], [], [], ['REMOTE_ADDR' => $ip]);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    private function authenticatedLimits(Request $request): array
    {
        $limiter = RateLimiter::limiter('authenticated');

        $this->assertNotNull($limiter, 'The "authenticated" rate limiter is not registered.');

        return $limiter($request);
    }

    #[Test]
    public function it_registers_the_id_route_pattern()
    {
        $this->assertSame('[0-9]+', Route::getPatterns()['id'] ?? null);
    }

    #[Test]
    public function it_reaches_the_route_when_id_is_numeric()
    {
        Route::get('/_pattern-test/{id}', fn ($id) => response()->json(['id' => $id]));

        $this->getJson('/_pattern-test/123')
            ->assertOk()
            ->assertJson(['id' => '123']);
    }

    #[Test]
    #[DataProvider('nonNumericIds')]
    public function it_returns_404_when_id_is_not_numeric(string $id)
    {
        Route::get('/_pattern-test/{id}', fn ($id) => response()->json(['id' => $id]));

        $this->getJson('/_pattern-test/' . $id)->assertNotFound();
    }

    public static function nonNumericIds(): array
    {
        return [
            'letters' => ['abc'],
            'digits followed by letters' => ['1abc'],
            'decimal' => ['1.5'],
            'negative' => ['-1'],
            'uuid' => ['550e8400-e29b-41d4-a716-446655440000'],
        ];
    }

    #[Test]
    public function it_does_not_apply_the_id_pattern_to_other_parameter_names()
    {
        Route::get('/_pattern-test-slug/{slug}', fn ($slug) => response()->json(['slug' => $slug]));

        $this->getJson('/_pattern-test-slug/abc')->assertOk();
    }

    #[Test]
    public function authenticated_limiter_buckets_by_user_id_when_user_is_present()
    {
        $limits = $this->authenticatedLimits($this->requestFromIp('10.0.0.1', (object) ['id' => 42]));

        $this->assertCount(2, $limits);
        $this->assertSame('user:42', $limits[0]->key);
        $this->assertSame(300, $limits[0]->maxAttempts);
        $this->assertSame('ip:10.0.0.1', $limits[1]->key);
        $this->assertSame(1000, $limits[1]->maxAttempts);
    }

    #[Test]
    public function authenticated_limiter_falls_back_to_ip_when_user_is_null()
    {
        $limits = $this->authenticatedLimits($this->requestFromIp('10.0.0.1'));

        $this->assertSame('user:ip:10.0.0.1', $limits[0]->key);
        $this->assertSame('ip:10.0.0.1', $limits[1]->key);
    }

    #[Test]
    public function authenticated_limiter_does_not_share_a_bucket_between_different_ips_without_user()
    {
        $first = $this->authenticatedLimits($this->requestFromIp('10.0.0.1'));
        $second = $this->authenticatedLimits($this->requestFromIp('10.0.0.2'));

        $this->assertNotSame($first[0]->key, $second[0]->key);
    }

    #[Test]
    public function authenticated_limiter_does_not_share_a_bucket_between_user_and_anonymous_requests()
    {
        $authenticated = $this->authenticatedLimits($this->requestFromIp('10.0.0.1', (object) ['id' => 42]));
        $anonymous = $this->authenticatedLimits($this->requestFromIp('10.0.0.1'));

        $this->assertNotSame($authenticated[0]->key, $anonymous[0]->key);
    }
}
