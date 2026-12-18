<?php

namespace Tests\Unit\Exceptions;

use App\Http\Resources\ExceptionResource;
use App\Models\ApiException;
use App\Repositories\Contracts\ApiExceptionRepositoryInterface;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

/**
 * Persistência de exceções em api_exceptions: requisições HTTP (render) e console/fila (report).
 */
class ExceptionPersistenceTest extends TestCase
{
    private ?bool $originalRunningInConsole = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalRunningInConsole = $this->app->runningInConsole();
    }

    protected function tearDown(): void
    {
        $this->setRunningInConsole($this->originalRunningInConsole ?? true);
        parent::tearDown();
    }

    /**
     * O PHPUnit sempre roda em console; para simular um servidor web trocamos a flag do Application.
     */
    private function setRunningInConsole(bool $value): void
    {
        $property = new \ReflectionProperty($this->app, 'isRunningInConsole');
        $property->setAccessible(true);
        $property->setValue($this->app, $value);
    }

    // ------------------------------------------------------------------
    // ExceptionResource
    // ------------------------------------------------------------------

    #[Test]
    public function in_console_the_resource_describes_the_origin_as_cli()
    {
        $this->setRunningInConsole(true);
        $exception = new \RuntimeException('boom from cron', 42);

        $data = (new ExceptionResource($exception))->toArray(request());

        $this->assertSame('CLI', $data['method']);
        $this->assertSame('127.0.0.1', $data['ip']);
        $this->assertSame('http://localhost', $data['url']);
        $this->assertSame(\RuntimeException::class, $data['type']);
        $this->assertSame('boom from cron', $data['message']);
        $this->assertSame(42, $data['code']);
        $this->assertSame($exception->getFile(), $data['file']);
        $this->assertSame($exception->getLine(), $data['line']);
        $this->assertNotEmpty($data['trace']);
        $this->assertNull($data['user_id']);
    }

    #[Test]
    public function in_a_web_request_the_resource_describes_the_real_request()
    {
        $this->setRunningInConsole(false);
        $request = Request::create('/api/something?x=1', 'POST', ['name' => 'abc'], [], [], ['REMOTE_ADDR' => '10.1.2.3']);

        $data = (new ExceptionResource(new \RuntimeException('web failure')))->toArray($request);

        $this->assertSame('POST', $data['method']);
        $this->assertSame('10.1.2.3', $data['ip']);
        $this->assertSame('http://localhost/api/something?x=1', $data['url']);
        $this->assertSame(json_encode(['name' => 'abc', 'x' => '1']), $data['request']);
    }

    #[Test]
    public function the_resource_masks_passwords_and_tokens_in_the_request_payload()
    {
        $this->setRunningInConsole(false);
        $request = Request::create('/api/auth/login', 'POST', [
            'email' => 'user@example.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'current_password' => 'antiga123',
            'Token' => 'abc-reset-token',
        ]);

        $payload = json_decode((new ExceptionResource(new \RuntimeException('x')))->toArray($request)['request'], true);

        $this->assertSame('user@example.com', $payload['email']);
        foreach (['password', 'password_confirmation', 'current_password', 'Token'] as $key) {
            $this->assertSame('********', $payload[$key], "$key deveria estar mascarado");
        }
    }

    #[Test]
    public function the_resource_masks_sensitive_values_in_nested_payloads()
    {
        $this->setRunningInConsole(false);
        $request = Request::create('/api/users', 'POST', [
            'name' => 'Fulano',
            'user' => ['name' => 'Beltrano', 'password' => 'aninhada123'],
            'users' => [['email' => 'a@b.com', 'password' => 'lista123']],
            'new_password' => ['segredo' => 'x'],
        ]);

        $raw = (new ExceptionResource(new \RuntimeException('x')))->toArray($request)['request'];
        $payload = json_decode($raw, true);

        $this->assertSame('Beltrano', $payload['user']['name']);
        $this->assertSame('********', $payload['user']['password']);
        $this->assertSame('a@b.com', $payload['users'][0]['email']);
        $this->assertSame('********', $payload['users'][0]['password']);
        $this->assertSame('********', $payload['new_password']);
        $this->assertStringNotContainsString('aninhada123', $raw);
        $this->assertStringNotContainsString('lista123', $raw);
    }

    #[Test]
    public function the_resource_keeps_non_sensitive_payloads_untouched()
    {
        $this->setRunningInConsole(false);
        $request = Request::create('/api/something', 'POST', ['name' => 'abc', 'items' => [1, 2]]);

        $data = (new ExceptionResource(new \RuntimeException('x')))->toArray($request);

        $this->assertSame(json_encode(['name' => 'abc', 'items' => [1, 2]]), $data['request']);
    }

    #[Test]
    public function a_password_sent_in_a_failing_request_is_neither_persisted_nor_returned_in_clear_text()
    {
        $this->setRunningInConsole(false);
        Route::post('/__test/leak', fn () => throw new \RuntimeException('boom with password'));

        $response = $this->postJson('/__test/leak', ['email' => 'a@b.com', 'password' => 'segredo-do-usuario'], ['Accept' => 'application/json']);

        $response->assertStatus(500);
        $this->assertStringNotContainsString('segredo-do-usuario', $response->getContent());
        $this->assertStringNotContainsString('segredo-do-usuario', (string) ApiException::latest('id')->first()->request);
        $this->assertStringContainsString('a@b.com', (string) ApiException::latest('id')->first()->request);
    }

    #[Test]
    public function the_resource_exposes_validation_errors()
    {
        try {
            validator(['a' => null], ['a' => 'required'])->validate();
        } catch (ValidationException $e) {
            $data = (new ExceptionResource($e))->toArray(request());
        }

        $this->assertArrayHasKey('a', $data['error']);
    }

    #[Test]
    public function the_resource_has_no_validation_errors_for_other_exceptions()
    {
        $data = (new ExceptionResource(new \RuntimeException('x')))->toArray(request());

        $this->assertNull($data['error']);
    }

    // ------------------------------------------------------------------
    // Console / fila / cron (report)
    // ------------------------------------------------------------------

    #[Test]
    public function reporting_an_exception_in_console_persists_it()
    {
        $this->setRunningInConsole(true);

        $this->app->make(ExceptionHandler::class)->report(new \RuntimeException('cron failed'));

        $this->assertSame(1, ApiException::count());
        $row = ApiException::first();
        $this->assertSame(\RuntimeException::class, $row->type);
        $this->assertSame('cron failed', $row->message);
        $this->assertSame('CLI', $row->method);
        $this->assertSame('127.0.0.1', $row->ip);
    }

    #[Test]
    public function the_global_report_helper_persists_in_console()
    {
        $this->setRunningInConsole(true);

        report(new \LogicException('reported inside a catch'));

        $this->assertDatabaseHas('api_exceptions', ['message' => 'reported inside a catch']);
    }

    #[Test]
    public function reporting_in_a_web_context_does_not_persist_twice()
    {
        // Em HTTP a gravação é feita pelo render; o report ignora para não duplicar.
        $this->setRunningInConsole(false);

        $this->app->make(ExceptionHandler::class)->report(new \RuntimeException('web failure'));

        $this->assertSame(0, ApiException::count());
    }

    #[Test]
    public function a_failure_while_persisting_in_console_does_not_break_the_report()
    {
        $this->setRunningInConsole(true);
        $repository = Mockery::mock(ApiExceptionRepositoryInterface::class);
        $repository->shouldReceive('createApiException')->andThrow(new \RuntimeException('database is down'));
        $this->app->instance(ApiExceptionRepositoryInterface::class, $repository);
        Log::shouldReceive('error')->atLeast()->once();
        Log::shouldReceive('channel')->andReturnSelf();
        Log::shouldReceive('log', 'debug', 'info', 'warning', 'critical', 'emergency', 'alert', 'notice')->zeroOrMoreTimes();

        $this->app->make(ExceptionHandler::class)->report(new \RuntimeException('cron failed'));

        $this->assertTrue(true, 'O report não pode lançar mesmo quando o banco falha');
    }

    // ------------------------------------------------------------------
    // HTTP (render)
    // ------------------------------------------------------------------

    #[Test]
    public function a_404_is_persisted_and_rendered_with_the_api_exception_resource()
    {
        $this->setRunningInConsole(false);

        $response = $this->getJson('/api/this-route-does-not-exist', ['Accept' => 'application/json']);

        $response->assertStatus(404);
        $response->assertJsonStructure(['data' => ['id', 'user', 'ip', 'type', 'message', 'error', 'code', 'method', 'request']]);
        $this->assertSame(1, ApiException::count());
        $this->assertSame('GET', ApiException::first()->method);
    }

    #[Test]
    public function an_unhandled_exception_in_a_web_request_returns_500_and_is_persisted_exactly_once()
    {
        $this->setRunningInConsole(false);
        Route::get('/__test/boom', fn () => throw new \RuntimeException('boom in controller'));

        $response = $this->getJson('/__test/boom', ['Accept' => 'application/json']);

        $response->assertStatus(500);
        $this->assertSame('boom in controller', $response->json('data.message'));
        $this->assertSame(1, ApiException::where('message', 'boom in controller')->count());
    }

    #[Test]
    public function a_conflict_exception_is_rendered_as_409_and_persisted()
    {
        $this->setRunningInConsole(false);
        Route::get('/__test/conflict', fn () => throw new ConflictHttpException('already deleted'));

        $response = $this->getJson('/__test/conflict', ['Accept' => 'application/json']);

        $response->assertStatus(409);
        $this->assertSame('already deleted', $response->json('data.message'));
        $this->assertDatabaseHas('api_exceptions', [
            'type' => ConflictHttpException::class,
            'message' => 'already deleted',
        ]);
    }

    #[Test]
    public function a_validation_exception_is_rendered_as_422_and_persisted_with_its_errors()
    {
        $this->setRunningInConsole(false);
        Route::get('/__test/validation', fn () => validator(['a' => null], ['a' => 'required'])->validate());

        $response = $this->getJson('/__test/validation', ['Accept' => 'application/json']);

        $response->assertStatus(422);
        $this->assertSame(1, ApiException::where('type', ValidationException::class)->count());
        $this->assertArrayHasKey('a', ApiException::where('type', ValidationException::class)->first()->error);
    }

    #[Test]
    public function the_http_response_is_still_returned_when_persisting_fails()
    {
        $this->setRunningInConsole(false);
        $repository = Mockery::mock(ApiExceptionRepositoryInterface::class);
        $repository->shouldReceive('createApiException')->andThrow(new \RuntimeException('database is down'));
        $this->app->instance(ApiExceptionRepositoryInterface::class, $repository);
        Log::shouldReceive('error')->atLeast()->once();
        Route::get('/__test/boom2', fn () => throw new ConflictHttpException('conflict while db is down'));

        $response = $this->getJson('/__test/boom2', ['Accept' => 'application/json']);

        $response->assertStatus(409);
        $this->assertSame('conflict while db is down', $response->json('message'));
        $this->assertSame(0, DB::table('api_exceptions')->count());
    }
}
