<?php

use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\SlidingJwtRefresh;
use App\Http\Resources\ExceptionResource;
use App\Http\Resources\ApiExceptionResource;
use App\Models\ApiException;
use App\Repositories\Contracts\ApiExceptionRepositoryInterface;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\Illuminate\Http\Middleware\HandleCors::class);

        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'auth' => AuthMiddleware::class,
            'role' => RoleMiddleware::class,
            'jwt.refresh' => SlidingJwtRefresh::class,
            'manager-requirement' => \App\Http\Middleware\ManagerRequiredDataMiddleware::class,
            'director-requirement' => \App\Http\Middleware\DirectorRequiredDataMiddleware::class,
        ]);

        $middleware->api(append: [
            SlidingJwtRefresh::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $persist = function (Throwable $e): \Illuminate\Http\JsonResponse {
            $resource = (new ExceptionResource($e))->toArray(request());

            if (method_exists($e, 'getStatusCode')) {
                $statusCode = $e->getStatusCode();
            } else {
                $statusCode = match (true){
                    $e instanceof \Illuminate\Validation\ValidationException => 422,
                    $e instanceof \Illuminate\Auth\AuthenticationException => 401,
                    $e instanceof \Illuminate\Database\QueryException
                    && in_array($e->errorInfo[1] ?? null, [1451, 1452]) => 409,
                    default => 500
                };

                if ($e instanceof \Illuminate\Database\QueryException
                    && in_array($e->errorInfo[1] ?? null, [1451, 1452])) {

                    $resource['trace'] = $e->getMessage() . "\n" . $resource['trace'];
                    Log::warning('Foreign key violation', ['sql_error' => $e->getMessage()]);

                    $resource['message'] = $e->errorInfo[1] === 1451
                        ? 'Not possible delete: exists others registers related to this item.'
                        : 'Not possible save: the register related does not exists';
                }
            }

            $headers = method_exists($e, 'getHeaders') ? $e->getHeaders() : [];
            if ($e instanceof ThrottleRequestsException) {
                return (new ApiExceptionResource(new ApiException($resource)))
                    ->response()
                    ->setStatusCode($statusCode)
                    ->withHeaders($headers);
            }

            try {
                $repository = app(ApiExceptionRepositoryInterface::class);
                $apiException = $repository->createApiException(\App\DTO\Repository\ApiExceptionRepositoryDTO::fromArray($resource));
                return (new ApiExceptionResource($apiException))
                    ->response()
                    ->setStatusCode($statusCode)
                    ->withHeaders($headers);
            } catch (\Throwable $ex) {
                Log::error('Exception failed to be persisted on database: ' . $ex->getMessage());
            }

            return response()->json($resource, $statusCode, $headers);
        };

        $exceptions->render(function (Throwable $e) use ($persist):\Illuminate\Http\JsonResponse {
            return $persist($e);
        });
        $exceptions->report(function (Throwable $e) use ($persist): void {
            if (!app()->runningInConsole()) {
                return;
            }

            $persist($e);
        });
    })->create();
