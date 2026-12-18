<?php

namespace App\DTO\Service;

use App\Enums\OrderDirection;
use Carbon\Carbon;

readonly class ActivityServiceDTO
{
    public function __construct(
        public string|array|null $activity_type,
        public int|array|null $exam_attempt_id,
        public int|array|null $user_progress_id,
        public int|array|null $payment_id,
        public ?string $ip_address,
        public ?string $browser,
        public ?string $os,
        public ?int $is_robot,
        public ?int $is_mobile,
        public ?int $is_desktop,
        public ?int $is_tablet,
        public ?string $robot,
        public ?string $device,
        public int|array|null $customer_id,
        public int|array|null $tenant_id,
        public int|array|null $instructor_id,
        public int|array|null $user_id,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            activity_type: $data['activity_type'] ?? null,
            exam_attempt_id: $data['exam_attempt_id'] ?? null,
            user_progress_id: $data['user_progress_id'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            ip_address: $data['ip_address'] ??  null,
            browser: $data['browser'] ?? null,
            os: $data['os'] ?? null,
            is_robot: $data['is_robot'] ?? null,
            is_mobile: $data['is_mobile'] ?? null,
            is_desktop: $data['is_desktop'] ?? null,
            is_tablet: $data['is_tablet'] ?? null,
            robot: $data['robot'] ?? null,
            device: $data['device'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            instructor_id: $data['instructor_id'] ?? null,
            user_id: $data['user_id'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null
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
            'device' => $this->device,
            'robot' => $this->robot,
            'customer_id' => $this->customer_id,
            'tenant_id' => $this->tenant_id,
            'instructor_id' => $this->instructor_id,
            'user_id' => $this->user_id,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
