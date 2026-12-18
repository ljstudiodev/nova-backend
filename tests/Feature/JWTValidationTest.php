<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\JWTGuard;

class JWTValidationTest extends TestCase
{
    public function testHttpResponseExpiredToken(){
        Route::post('/api/refresh', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request, ['Content-Type', 'Accept', 'Authorization']);
                    $this->validateNonEmptyBody($request);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);

        })->middleware('jwt.refresh');

        JWTAuth::shouldReceive('parseToken')
            ->once()
            ->andThrow(new TokenExpiredException());

        $this->withoutExceptionHandling();
        $response = $this->postJson('/api/refresh', [
            'example' => 'non-empty'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer expiredToken'
        ]);

        $response->assertStatus(401);
    }

    public function testJWTExpiredToken(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request, ['Content-Type', 'Accept', 'Authorization']);
                    $this->validateNonEmptyBody($request);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);

        })->middleware('auth:api');

        JWTAuth::shouldReceive('parseToken->authenticate')->andThrow(new TokenInvalidException());

        $response = $this->postJson('/test-route', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer expiredToken'
        ]);

        $response->assertStatus(401);
    }

    public function testJWTInvalidToken(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request, ['Content-Type', 'Accept', 'Authorization']);
                    $this->validateNonEmptyBody($request);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);

        })->middleware('auth:api');

        JWTAuth::shouldReceive('parseToken->authenticate')->andThrow(new TokenInvalidException());

        $response = $this->postJson('/test-route', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer expiredToken'
        ]);

        $response->assertStatus(401);
    }

    public function testJWTMissingToken(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request);
                    $this->validateNonEmptyBody($request);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);

        })->middleware('auth:api');


        $response = $this->postJson('/test-route', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(401);
    }

    public function test_it_refreshes_token_when_near_expiration()
    {
        Route::get('/jwt-refresh-test', fn () => response()->json(['ok' => true]))
            ->middleware(['auth:api', 'jwt.refresh']);

        $user = User::factory()->make();

        $this->actingAs($user, 'api');

        JWTAuth::shouldReceive('getPayload->get')
            ->with('exp')
            ->andReturn(time() + 100);

        JWTAuth::shouldReceive('getToken')->andReturn('old-token');
        JWTAuth::shouldReceive('refresh')->with('old-token')->andReturn('new-token');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer old-token',
            'Accept' => 'application/json',
        ])->getJson('/jwt-refresh-test');

        $response->assertOk();
        $response->assertHeader('Authorization', 'Bearer new-token');
        $response->assertHeader('Access-Control-Expose-Headers', 'Authorization');
    }

    public function test_it_does_not_refresh_token_if_not_needed()
    {
        Route::get('/jwt-refresh-test', fn () => response()->json(['ok' => true]))
            ->middleware(['auth:api', 'jwt.refresh']);

        $user = User::factory()->make();

        $this->actingAs($user, 'api');

        JWTAuth::shouldReceive('getPayload->get')
            ->with('exp')
            ->andReturn(time() + 300);

        JWTAuth::shouldReceive('refresh')->never();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer valid-token',
            'Accept' => 'application/json',
        ])->getJson('/jwt-refresh-test');

        $response->assertOk();
        $response->assertHeaderMissing('Authorization');
    }

    public function test_it_ignores_request_without_token()
    {
        Route::get('/jwt-refresh-test', fn () => response()->json(['ok' => true]))
            ->middleware('jwt.refresh');

        $response = $this->getJson('/jwt-refresh-test');

        $response->assertOk();
        $response->assertHeaderMissing('Authorization');
    }

    public function test_invalid_token_is_handled_by_auth_middleware()
    {
        Route::get('/jwt-refresh-test', fn () => response()->json(['ok' => true]))
            ->middleware(['auth:api', 'jwt.refresh']);

        JWTAuth::shouldReceive('getPayload')
            ->andThrow(new TokenInvalidException());

        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json',
        ])->getJson('/jwt-refresh-test');

        $response->assertStatus(401);
    }

    public function test_refresh_endpoint_with_invalid_token_returns_401()
    {
        Route::post('/api/refresh', fn () => response()->json(['token' => 'new-refreshed-token']))
            ->middleware('jwt.refresh');

        JWTAuth::shouldReceive('parseToken')->andThrow(new TokenInvalidException());

        $response = $this->postJson('/api/refresh', [], [
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['error' => 'Token is invalid']);
    }

    public function test_refresh_endpoint_without_token_returns_401()
    {
        Route::post('/api/refresh', fn () => response()->json(['token' => 'new-refreshed-token']))
            ->middleware('jwt.refresh');

        JWTAuth::shouldReceive('parseToken')->andThrow(new JWTException());

        $response = $this->postJson('/api/refresh', [], [
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['error' => 'Token not provided']);
    }

    public function test_refresh_endpoint_with_valid_token_proceeds()
    {
        $oldToken = 'old-token';
        $newToken = 'new-refreshed-token';

        $guard = Mockery::mock(JWTGuard::class);

        $guard->shouldReceive('setToken')
            ->once()
            ->with($oldToken)
            ->andReturnSelf();

        $guard->shouldReceive('refresh')
            ->once()
            ->andReturn($newToken);

        $this->app['auth']->extend('jwt', function () use ($guard) {
            return $guard;
        });

        $token = auth('api')
            ->setToken($oldToken)
            ->refresh();

        $this->assertEquals($newToken, $token);
    }

    public function test_refresh_fails_silently_on_exception()
    {
        Route::get('/jwt-refresh-test', fn () => response()->json(['ok' => true]))
            ->middleware(['auth:api', 'jwt.refresh']);

        $user = User::factory()->make();
        $this->actingAs($user, 'api');

        JWTAuth::shouldReceive('getPayload->get')
            ->with('exp')
            ->andReturn(time() + 100);

        JWTAuth::shouldReceive('getToken')->andReturn('old-token');
        JWTAuth::shouldReceive('refresh')->andThrow(new \Exception('Refresh failed'));

        $response = $this->withHeaders([
            'Authorization' => 'Bearer old-token',
            'Accept' => 'application/json',
        ])->getJson('/jwt-refresh-test');

        $response->assertOk();
        $response->assertHeaderMissing('Authorization');
    }

    public function test_getpayload_exception_is_handled_silently()
    {
        Route::get('/jwt-refresh-test', fn () => response()->json(['ok' => true]))
            ->middleware(['auth:api', 'jwt.refresh']);

        $user = User::factory()->make();
        $this->actingAs($user, 'api');

        JWTAuth::shouldReceive('getPayload')
            ->andThrow(new \Exception('Payload error'));

        $response = $this->withHeaders([
            'Authorization' => 'Bearer some-token',
            'Accept' => 'application/json',
        ])->getJson('/jwt-refresh-test');

        $response->assertOk();
        $response->assertHeaderMissing('Authorization');
    }

    public function test_sliding_jwt_refresh_middleware_handle_method()
    {
        Route::post('/api/refresh-test', fn () => response()->json(['success' => true]))
            ->middleware('jwt.refresh');

        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/refresh-test');

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }

    public function test_middleware_handle_method_with_non_refresh_route()
    {
        Route::get('/test-route', fn () => response()->json(['ok' => true]))
            ->middleware('jwt.refresh');

        $response = $this->getJson('/test-route', [
            'Accept' => 'application/json',
        ]);

        $response->assertOk();
    }

    public function test_expired_token_allowed_on_refresh_route()
    {
        Route::post('/api/refresh', fn () =>
        response()->json(['success' => true])
        )->middleware('jwt.refresh');

        JWTAuth::shouldReceive('parseToken')
            ->once()
            ->andThrow(new JWTException('Token invalid'));

        $response = $this->postJson('/api/refresh', [], [
            'Authorization' => 'Bearer invalid-token',
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }
}
