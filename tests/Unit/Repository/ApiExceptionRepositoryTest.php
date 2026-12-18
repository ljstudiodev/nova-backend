<?php

namespace Repository;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\Models\ApiException;
use App\Models\User;
use App\Repositories\Implementation\ApiExceptionRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionRepositoryTest extends TestCase
{
    private ApiExceptionRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(ApiExceptionRepository::class);
    }

    #[Test]
    public function it_creates_api_exception()
    {
        $user = User::factory()->create();
        $dto = ApiExceptionRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'type' => 'api_exception',
            "message" => 'Error Acme Exception',
            "error" => null,
            "ip" => "172.0.0.1",
            'method' => 'GET',
            "request" => "[]",
            "file" => "path/to/file",
            "line" => 5,
            "url" => "/path/to/endpoint",
            "trace" => 'traceback'
        ]);

        $apiException = $this->repository->createApiException($dto);

        $this->assertInstanceOf(ApiException::class, $apiException);

        $this->assertEquals($dto->user_id, $apiException->user_id);
        $this->assertEquals($dto->type, $apiException->type);
        $this->assertEquals($dto->message, $apiException->message);
        $this->assertEquals($dto->method, $apiException->method);
        $this->assertEquals($dto->request, $apiException->request);
        $this->assertEquals($dto->file, $apiException->file);
        $this->assertEquals($dto->line, $apiException->line);
        $this->assertEquals($dto->url, $apiException->url);
        $this->assertEquals($dto->trace, $apiException->trace);
        $this->assertEquals($dto->ip, $apiException->ip);
    }

    #[Test]
    public function it_creates_api_exception_without_authorization()
    {
        $dto = ApiExceptionRepositoryDTO::fromArray([
            'user_id' => null,
            'type' => 'api_exception',
            "message" => 'Error Acme Exception',
            "error" => null,
            "ip" => "172.0.0.1",
            'method' => 'GET',
            "request" => "[]",
            "file" => "path/to/file",
            "line" => 5,
            "url" => "/path/to/endpoint",
            "trace" => 'traceback'
        ]);

        $apiException = $this->repository->createApiException($dto);

        $this->assertInstanceOf(ApiException::class, $apiException);

        $this->assertEquals($dto->user_id, $apiException->user_id);
        $this->assertEquals($dto->type, $apiException->type);
        $this->assertEquals($dto->message, $apiException->message);
        $this->assertEquals($dto->method, $apiException->method);
        $this->assertEquals($dto->request, $apiException->request);
        $this->assertEquals($dto->file, $apiException->file);
        $this->assertEquals($dto->line, $apiException->line);
        $this->assertEquals($dto->url, $apiException->url);
        $this->assertEquals($dto->trace, $apiException->trace);
        $this->assertEquals($dto->ip, $apiException->ip);
    }
}
