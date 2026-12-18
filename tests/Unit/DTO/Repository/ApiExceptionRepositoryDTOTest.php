<?php

namespace DTO\Repository;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiExceptionRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $user = User::factory()->create();
        $data = [
            "user_id" => $user->id,
            "ip" => 'localhost',
            "type" => 'Exception',
            "message" => 'acme_nova_backend',
            "error" => null,
            "trace" => 'trace/to/exception/file',
            "file" => 'path/to/file',
            "line" => 5,
            "url" => 'path/to/endpoint',
            "method" => 'GET',
            "request" => "[]"
        ];

        $dto = ApiExceptionRepositoryDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['ip'], $dto->ip);
        $this->assertEquals($data['type'], $dto->type);
        $this->assertEquals($data['message'], $dto->message);
        $this->assertEquals($data['trace'], $dto->trace);
        $this->assertEquals($data['file'], $dto->file);
        $this->assertEquals($data['line'], $dto->line);
        $this->assertEquals($data['url'], $dto->url);
        $this->assertEquals($data['method'], $dto->method);
        $this->assertEquals($data['request'], $dto->request);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $user = User::factory()->create();
        $data = [
            "user_id" => null,
            "ip" => 'localhost',
            "type" => 'Exception',
            "message" => 'acme_nova_backend',
            "error" => null,
            "trace" => 'trace/to/exception/file',
            "file" => 'path/to/file',
            "line" => 5,
            "url" => 'path/to/endpoint',
            "method" => 'GET',
            "request" => "[]"
        ];

        $dto = ApiExceptionRepositoryDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertEquals($array['user_id'], $dto->user_id);
        $this->assertEquals($array['ip'], $dto->ip);
        $this->assertEquals($array['type'], $dto->type);
        $this->assertEquals($array['message'], $dto->message);
        $this->assertEquals($array['trace'], $dto->trace);
        $this->assertEquals($array['file'], $dto->file);
        $this->assertEquals($array['line'], $dto->line);
        $this->assertEquals($array['url'], $dto->url);
        $this->assertEquals($array['method'], $dto->method);
        $this->assertEquals($array['request'], $dto->request);
    }
}
