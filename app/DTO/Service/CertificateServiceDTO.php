<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;

readonly class CertificateServiceDTO
{
    use TracksSentFieldsTrait;

    /**
     * Create a new class instance.
     */
    public function __construct(
        public int|array|null $user_id,
        public int|array|null $course_id,
        public ?int $supervisor_id,
        public ?string $certificate_hash,
        public ?string $due_date,
        public ?bool $is_active,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public array $sent = []
    ){}

    public static function fromArray(array $data){
        return new self(
            user_id: $data['user_id'] ?? null,
            course_id: $data['course_id'] ?? null,
            supervisor_id: $data['supervisor_id'] ?? null,
            certificate_hash: $data['certificate_hash'] ?? null,
            due_date: $data['due_date'] ?? null,
            is_active: $data['is_active'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(){
        return [
            'user_id' => $this->user_id,
            'course_id' => $this->course_id,
            'supervisor_id' => $this->supervisor_id,
            'certificate_hash' => $this->certificate_hash,
            'due_date' => $this->due_date,
            'is_active' => $this->is_active,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
