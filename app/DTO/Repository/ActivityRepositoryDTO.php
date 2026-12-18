<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;

readonly class ActivityRepositoryDTO
{
    public function __construct(
        public string|array|null $activity_type,
        public int|array|null $exam_attempt_id,
        public int|array|null $user_progress_id,
        public int|array|null $payment_id,
        public ?string $ip_address,
        public ?string $browser,
        public ?string $os,
        public ?string $device_type,
        public ?string $device,
        public ?string $robot,
        public int|array|null $customer_id,
        public int|array|null $tenant_id,
        public int|array|null $instructor_id,
        public int|array|null $user_id,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            activity_type: $data['activity_type'] ?? null,
            exam_attempt_id: $data['exam_attempt_id'] ?? null,
            user_progress_id: $data['user_progress_id'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            ip_address: $data['ip_address'] ?? null,
            browser: $data['browser'] ?? null,
            os: $data['os'] ?? null,
            device_type: $data['device_type'] ?? null,
            device: $data['device'] ?? null,
            robot: $data['robot'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            instructor_id: $data['instructor_id'] ?? null,
            user_id: $data['user_id'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'activity_type' => $this->activity_type,
            'exam_attempt_id' => $this->exam_attempt_id,
            'user_progress_id' => $this->user_progress_id,
            'payment_id' => $this->payment_id,
            'ip_address' => $this->ip_address,
            'browser' => $this->browser,
            'os' => $this->os,
            'device_type' => $this->device_type,
            'device' => $this->device,
            'robot' => $this->robot,
        ];
    }
}
