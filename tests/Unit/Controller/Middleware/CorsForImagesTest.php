<?php

namespace Middleware;

use App\Http\Middleware\CorsForImages;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CorsForImagesTest extends TestCase
{
    #[Test]
    public function it_handles_options_request_with_cors_headers()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'OPTIONS');
        
        $response = $middleware->handle($request, function ($req) {
            return new Response('Should not reach here');
        });
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('', $response->getContent());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('GET, POST, PUT, DELETE, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertEquals('Content-Type, Authorization, X-Requested-With', $response->headers->get('Access-Control-Allow-Headers'));
        $this->assertEquals('86400', $response->headers->get('Access-Control-Max-Age'));
    }

    #[Test]
    public function it_adds_cors_headers_to_get_requests()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'GET');
        
        $response = $middleware->handle($request, function ($req) {
            return new Response('Test content', 200);
        });
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('Test content', $response->getContent());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('GET, POST, PUT, DELETE, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertEquals('Content-Type, Authorization, X-Requested-With', $response->headers->get('Access-Control-Allow-Headers'));
        $this->assertEquals('cross-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
        $this->assertEquals('true', $response->headers->get('Access-Control-Allow-Credentials'));
    }

    #[Test]
    public function it_adds_cors_headers_to_post_requests()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'POST', ['data' => 'test']);
        
        $response = $middleware->handle($request, function ($req) {
            return new Response('Created', 201);
        });
        
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertEquals('Created', $response->getContent());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('GET, POST, PUT, DELETE, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertEquals('Content-Type, Authorization, X-Requested-With', $response->headers->get('Access-Control-Allow-Headers'));
        $this->assertEquals('cross-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
        $this->assertEquals('true', $response->headers->get('Access-Control-Allow-Credentials'));
    }

    #[Test]
    public function it_adds_cors_headers_to_put_requests()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'PUT', ['data' => 'updated']);
        
        $response = $middleware->handle($request, function ($req) {
            return new Response('Updated', 200);
        });
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('cross-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
        $this->assertEquals('true', $response->headers->get('Access-Control-Allow-Credentials'));
    }

    #[Test]
    public function it_adds_cors_headers_to_delete_requests()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'DELETE');
        
        $response = $middleware->handle($request, function ($req) {
            return new Response('', 204);
        });
        
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('cross-origin', $response->headers->get('Cross-Origin-Resource-Policy'));
        $this->assertEquals('true', $response->headers->get('Access-Control-Allow-Credentials'));
    }

    #[Test]
    public function it_preserves_original_response_content_and_status()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'GET');
        
        $expectedContent = json_encode(['data' => 'test', 'status' => 'success']);
        $expectedStatus = 201;
        
        $response = $middleware->handle($request, function ($req) use ($expectedContent, $expectedStatus) {
            return new Response($expectedContent, $expectedStatus);
        });
        
        $this->assertEquals($expectedStatus, $response->getStatusCode());
        $this->assertEquals($expectedContent, $response->getContent());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
    }

    #[Test]
    public function it_does_not_call_next_middleware_for_options_requests()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'OPTIONS');
        
        $nextCalled = false;
        
        $response = $middleware->handle($request, function ($req) use (&$nextCalled) {
            $nextCalled = true;
            return new Response('Should not reach here');
        });
        
        $this->assertFalse($nextCalled, 'Next middleware should not be called for OPTIONS requests');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('', $response->getContent());
    }

    #[Test]
    public function it_calls_next_middleware_for_non_options_requests()
    {
        $middleware = new CorsForImages();
        
        $request = Request::create('/test', 'GET');
        
        $nextCalled = false;
        
        $response = $middleware->handle($request, function ($req) use (&$nextCalled) {
            $nextCalled = true;
            return new Response('Next middleware called');
        });
        
        $this->assertTrue($nextCalled, 'Next middleware should be called for non-OPTIONS requests');
        $this->assertEquals('Next middleware called', $response->getContent());
    }
}