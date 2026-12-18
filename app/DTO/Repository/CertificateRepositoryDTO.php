<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class CertificateRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public int|array|null $user_id,
        public int|array|null $course_id,
        public ?int $supervisor_id,
        public ?string $due_date,
        public ?bool $is_active,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data):self {
        return new self(
            user_id: $data['user_id'] ?? null,
            course_id: $data['course_id'] ?? null,
            supervisor_id: $data['supervisor_id'] ?? null,
            due_date: $data['due_date'] ?? null,
            is_active: $data['is_active'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray():array {
        return [
            'user_id' => $this->user_id,
            'course_id' => $this->course_id,
            'due_date' => $this->due_date,
        ];
    }
}
