<?php

namespace Controller;

use App\Models\ApiException;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Unlimited;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    private function hit(string $method, string $uri, array $data = [], string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->json($method, $uri, $data);
    }

    private function resend(string $email, string $ip = '10.0.0.1')
    {
        return $this->hit('POST', '/api/email/resend', ['email' => $email], $ip);
    }

    // ---------- public-ip ----------

    #[Test]
    public function public_ip_allows_60_requests_per_minute_and_blocks_the_61st()
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->hit('GET', '/api/countries')->assertOk();
        }

        $this->hit('GET', '/api/countries')->assertStatus(429);
    }

    #[Test]
    public function public_ip_is_counted_per_ip()
    {
        for ($i = 1; $i <= 61; $i++) {
            $this->hit('GET', '/api/countries', [], '10.0.0.1');
        }

        $this->hit('GET', '/api/countries', [], '10.0.0.1')->assertStatus(429);
        $this->hit('GET', '/api/countries', [], '10.0.0.2')->assertOk();
    }

    #[Test]
    public function public_ip_bucket_is_shared_between_the_public_routes()
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->hit('GET', '/api/countries');
        }

        $this->hit('GET', '/api/public/entities/list')->assertStatus(429);
    }

    // ---------- public-email ----------

    #[Test]
    public function public_email_allows_10_requests_per_hour_for_the_same_email_and_blocks_the_11th()
    {
        Notification::fake();

        for ($i = 1; $i <= 10; $i++) {
            $this->resend('same@test.com')->assertOk();
        }

        $this->resend('same@test.com')->assertStatus(429);
    }

    #[Test]
    public function public_email_ignores_the_case_of_the_email()
    {
        Notification::fake();

        for ($i = 1; $i <= 10; $i++) {
            $this->resend('same@test.com');
        }

        $this->resend('SAME@Test.com')->assertStatus(429);
    }

    #[Test]
    public function public_email_blocks_across_different_ips_for_the_same_email()
    {
        Notification::fake();

        for ($i = 1; $i <= 10; $i++) {
            $this->resend('same@test.com', '10.0.0.1');
        }

        $this->resend('same@test.com', '10.0.0.2')->assertStatus(429);
    }

    #[Test]
    public function public_email_does_not_affect_other_emails()
    {
        Notification::fake();

        for ($i = 1; $i <= 11; $i++) {
            $this->resend('first@test.com');
        }

        $this->resend('second@test.com')->assertOk();
    }

    #[Test]
    public function public_email_bucket_is_shared_between_login_register_and_resend()
    {
        Notification::fake();

        for ($i = 1; $i <= 4; $i++) {
            $this->hit('POST', '/api/login', ['email' => 'same@test.com', 'password' => 'wrong-password']);
        }
        for ($i = 1; $i <= 3; $i++) {
            $this->hit('POST', '/api/register', ['email' => 'same@test.com']);
        }
        for ($i = 1; $i <= 3; $i++) {
            $this->resend('same@test.com');
        }

        $this->resend('same@test.com')->assertStatus(429);
    }

    #[Test]
    public function public_email_does_not_limit_requests_without_a_valid_email()
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->hit('POST', '/api/email/resend', [])->assertUnprocessable();
        }

        foreach ([null, '', '   ', ['a@a.com']] as $value) {
            $limit = RateLimiter::limiter('public-email')(Request::create('/api/email/resend', 'POST', ['email' => $value]));
            $this->assertInstanceOf(Unlimited::class, $limit);
        }
    }

    // ---------- 429 response ----------

    #[Test]
    public function the_429_response_uses_the_api_format_and_carries_the_rate_limit_headers()
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->hit('GET', '/api/countries');
        }

        $response = $this->hit('GET', '/api/countries');

        $response->assertStatus(429)
            ->assertJsonStructure(['data' => ['id', 'user', 'ip', 'type', 'message', 'error', 'code', 'method', 'request']])
            ->assertJsonPath('data.type', ThrottleRequestsException::class)
            ->assertJsonPath('data.id', null)
            ->assertJsonPath('data.user', null);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit');
        $response->assertHeader('X-RateLimit-Remaining', '0');
    }

    #[Test]
    public function the_429_response_is_not_persisted()
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->hit('GET', '/api/countries');
        }
        $before = ApiException::count();

        $this->hit('GET', '/api/countries')->assertStatus(429);
        $this->hit('GET', '/api/countries')->assertStatus(429);

        $this->assertSame($before, ApiException::count());
    }

    // ---------- authenticated ----------

    #[Test]
    public function authenticated_limiter_has_the_expected_limits_and_keys()
    {
        $user = User::factory()->create();
        $request = Request::create('/x', 'GET', server: ['REMOTE_ADDR' => '10.0.0.9']);
        $request->setUserResolver(fn () => $user);

        $limits = RateLimiter::limiter('authenticated')($request);

        $this->assertCount(2, $limits);
        $this->assertSame(300, $limits[0]->maxAttempts);
        $this->assertSame(60, $limits[0]->decaySeconds);
        $this->assertSame('user:' . $user->id, $limits[0]->key);
        $this->assertSame(1000, $limits[1]->maxAttempts);
        $this->assertSame(60, $limits[1]->decaySeconds);
        $this->assertSame('ip:10.0.0.9', $limits[1]->key);
    }

    #[Test]
    public function authenticated_limiter_is_applied_per_user()
    {
        Route::middleware('throttle:authenticated')->get('/__throttle-test', fn () => response()->json(['ok' => true]));

        $first  = User::factory()->create();
        $second = User::factory()->create();

        for ($i = 1; $i <= 300; $i++) {
            $this->actingAs($first, 'api')->getJson('/__throttle-test')->assertOk();
        }

        $this->actingAs($first, 'api')->getJson('/__throttle-test')->assertStatus(429);
        $this->actingAs($second, 'api')->getJson('/__throttle-test')->assertOk();
    }

    #[Test]
    public function every_route_of_the_authenticated_group_has_the_authenticated_throttle()
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(
            fn ($route) => in_array('auth', $route->gatherMiddleware(), true)
        );

        $this->assertGreaterThan(50, $routes->count());
        $routes->each(fn ($route) => $this->assertContains(
            'throttle:authenticated',
            $route->gatherMiddleware(),
            "Route [{$route->uri()}] is missing throttle:authenticated"
        ));
    }

    // ---------- rotas deliberadamente sem throttle ----------

    #[Test]
    public function tenant_default_is_deliberately_not_throttled()
    {
        $route = Route::getRoutes()->match(Request::create('api/tenant/default', 'GET'));

        $throttles = array_filter($route->gatherMiddleware(), fn ($m) => is_string($m) && str_starts_with($m, 'throttle'));
        $this->assertEmpty($throttles, 'Route [api/tenant/default] should not be throttled.');
    }

    #[Test]
    public function refresh_requires_login_and_has_the_authenticated_throttle()
    {
        $route = Route::getRoutes()->match(Request::create('api/refresh', 'POST'));

        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('throttle:authenticated', $route->gatherMiddleware());
    }

    // ---------- atribuição nas rotas públicas ----------

    #[Test]
    public function public_routes_have_the_expected_throttles()
    {
        $expected = [
            ['POST', 'api/login', ['throttle:public-email', 'throttle:public-ip']],
            ['POST', 'api/register', ['throttle:public-email', 'throttle:public-ip']],
            ['POST', 'api/email/resend', ['throttle:public-email', 'throttle:public-ip']],
            ['GET', 'api/countries', ['throttle:public-ip']],
            ['GET', 'api/public/entities/list', ['throttle:public-ip']],
            ['GET', 'api/certificate-by-hash/abc', ['throttle:public-ip']],
            ['GET', 'api/email/verify/1/abc', ['signed', 'throttle:public-ip']],
        ];

        foreach ($expected as [$method, $uri, $middleware]) {
            $route = Route::getRoutes()->match(Request::create($uri, $method));

            foreach ($middleware as $name) {
                $this->assertContains($name, $route->gatherMiddleware(), "Route [$uri] is missing $name");
            }
        }
    }

    #[Test]
    public function every_throttle_used_by_the_routes_is_a_defined_limiter()
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $middleware) {
                if (is_string($middleware) && str_starts_with($middleware, 'throttle:')) {
                    $name = substr($middleware, strlen('throttle:'));
                    $this->assertNotNull(RateLimiter::limiter($name), "Limiter [$name] used by [{$route->uri()}] is not defined.");
                }
            }
        }
    }
}
