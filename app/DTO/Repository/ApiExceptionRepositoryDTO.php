<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;

readonly class ApiExceptionRepositoryDTO
{
    public function __construct(
        public ?int $user_id,
        public ?string $ip,
        public ?string $type,
        public ?string $message,
        public ?array $error,
        public ?string $trace,
        public ?string $file,
        public ?int $line,
        public ?string $url,
        public ?string $method,
        public ?string $request,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data["user_id"] ?? null,
            ip: $data["ip"] ?? null,
            type: $data["type"] ?? null,
            message: $data["message"] ?? null,
            error: $data["error"] ?? null,
            trace: $data["trace"] ?? null,
            file: $data["file"] ?? null,
            line: $data["line"] ?? null,
            url: $data["url"] ?? null,
            method: $data["method"] ?? null,
            request: $data["request"] ?? null,
            perPage: $data["perPage"] ?? null,
            orderColumn: $data["orderColumn"] ?? null,
            orderDirection: $data["orderDirection"] ?? null,
            created_at: $data["created_at"] ?? null,
            updated_at: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array{
        return [
            "user_id" => $this->user_id,
            "ip" => $this->ip,
            "type" => $this->type,
            "message" => $this->message,
            "error" => $this->error,
            "trace" => $this->trace,
            "file" => $this->file,
            "line" => $this->line,
            "url" => $this->url,
            "method" => $this->method,
            "request" => $this->request
        ];
    }
}
