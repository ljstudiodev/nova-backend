<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BaseControllerTest extends TestCase
{
    /**
     * @return void
     */
    public function testHttpResponseSuccess(){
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
        });

        $response = $this->postJson('/test-route', [
            'test' => 0001
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer 123'
        ]);

        $response->assertStatus(200);
    }

    /**
     * @return void
     */
    public function testHttpResponseSuccessWithoutAuthorization(){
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
        });

        $response = $this->postJson('/test-route', [
            'test' => 0001
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(200);
    }

    /**
     * @return void
     */
    public function testHttpResponseMalformedAuthorization(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);
        });

        $response = $this->postJson('/test-route', [
            'test' => 0001
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => '123'
        ]);

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Invalid Authorization header format']);
    }

    /**
     * @return void
     */
    public function testHttpResonseMissingRequiredHeader(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request, ['Custom-Header']);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);
        });

        $response = $this->postJson('/test-route', [
            'test' => 0001
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Missing required header: Custom-Header']);
    }

    public function testHttpResonseMissingRequiredHeaderValue(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request, ['Custom-Header']);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);
        });

        $response = $this->postJson('/test-route', [
            'test' => 0001
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Custom-Header' => ''
        ]);

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Missing value of required header: Custom-Header']);
    }


    /**
     * @return void
     */
    public function testHttpResponseMissingBody(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateNonEmptyBody($request);

                    return response()->json([
                        'headers' => $request->headers->all(),
                        'body' => $request->all()
                    ]);
                }
            };

            return $controller->handle($request);
        });

        $response = $this->postJson('/test-route', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Body cannot be empty']);
    }

    /**
     * Registra uma rota que valida headers e devolve 200, com ou sem o skip do Accept.
     */
    private function registerHeaderRoute(bool $skipAccept, array $removeHeaders = []): void
    {
        Route::post('/test-route', function (Request $request) use ($skipAccept, $removeHeaders) {
            // O Symfony injeta Accept/Content-Type padrão nas requisições de teste; removemos para simular a ausência real.
            foreach ($removeHeaders as $header) {
                $request->headers->remove($header);
            }

            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request, bool $skipAccept)
                {
                    $this->validateHeaders($request, [], $skipAccept);

                    return response()->json(['ok' => true]);
                }
            };

            return $controller->handle($request, $skipAccept);
        });
    }

    /**
     * @return void
     */
    public function testHttpResponseMissingAcceptHeaderIsRejectedByDefault(){
        $this->registerHeaderRoute(false, ['Accept']);

        $response = $this->call('POST', '/test-route', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['test' => 1]));

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Missing required header: Accept']);
    }

    /**
     * @return void
     */
    public function testHttpResponseMissingAcceptHeaderIsAcceptedWhenSkipped(){
        $this->registerHeaderRoute(true, ['Accept']);

        $response = $this->call('POST', '/test-route', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['test' => 1]));

        $response->assertStatus(200);
    }

    /**
     * @return void
     */
    public function testHttpResponseSkippingAcceptStillRequiresContentType(){
        $this->registerHeaderRoute(true, ['Accept', 'Content-Type']);

        $response = $this->call('POST', '/test-route', [], [], [], [], json_encode(['test' => 1]));

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Missing required header: Content-Type']);
    }

    /**
     * @return void
     */
    public function testHttpResponseSkippingAcceptStillRequiresCustomHeaders(){
        Route::post('/test-route', function (Request $request) {
            $controller = new class extends \App\Http\Controllers\Controller {
                public function handle(Request $request)
                {
                    $this->validateHeaders($request, ['Custom-Header'], true);

                    return response()->json(['ok' => true]);
                }
            };

            return $controller->handle($request);
        });

        $response = $this->call('POST', '/test-route', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['test' => 1]));

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Missing required header: Custom-Header']);
    }
}
