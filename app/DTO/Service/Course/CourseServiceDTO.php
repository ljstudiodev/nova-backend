<?php

namespace App\DTO\Service\Course;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use App\Enums\TimeRange;
use Carbon\Carbon;

readonly class CourseServiceDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public int|array|null    $training_id,
        public int|array|null    $course_dependency_id,
        public int|array|null  $price,
        public int|array|null $workload,
        public int|array|null $created_by,
        public int|array|null $instructor_id,
        public int|array|null $supervisor_id,
        public int|array|null $entity_id,
        public int|array|null $tenant_id,
        public int|array|null $customer_id,
        public ?int $certificate_validity_months,
        public ?bool $remove_thumbnail,
        public ?bool $remove_video_intro,
        public ?TimeRange $time_range,
        public ?bool $is_active,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
        public ?string $content_visibility = null,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            training_id: $data['training_id'] ?? null,
            course_dependency_id: $data['course_dependency_id'] ?? null,
            price: $data['price'] ?? null,
            workload: $data['workload'] ?? null,
            created_by: $data['created_by'] ?? null,
            instructor_id: $data['instructor_id'] ?? null,
            supervisor_id: $data['supervisor_id'] ?? null,
            entity_id: $data['entity_id'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            certificate_validity_months: $data['certificate_validity_months'] ?? null,
            remove_thumbnail: $data['remove_thumbnail'] ?? null,
            remove_video_intro: $data['remove_video_intro'] ?? null,
            time_range: isset($data['time_range']) ? TimeRange::tryFrom($data['time_range']) : null,
            is_active: $data['is_active'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: isset($data['orderDirection']) ? OrderDirection::tryFrom($data['orderDirection']) : null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null,
            content_visibility: $data['content_visibility'] ?? null,
            sent: array_keys($data)
        );
    }

    public function toArray(): array{
        return [
            'name' => $this->name,
            'training_id' => $this->training_id,
            'course_dependency_id' => $this->course_dependency_id,
            'price' => $this->price,
            'workload' => $this->workload,
            'created_by' => $this->created_by,
            'instructor_id' => $this->instructor_id,
            'supervisor_id' => $this->supervisor_id,
            'entity_id' => $this->entity_id,
            'tenant_id' => $this->tenant_id,
            'customer_id' => $this->customer_id,
            'content_visibility' => $this->content_visibility,
            'certificate_validity_months' => $this->certificate_validity_months,
            'remove_thumbnail' => $this->remove_thumbnail,
            'remove_video_intro' => $this->remove_video_intro,
            'time_range' => $this->time_range,
            'is_active' => $this->is_active,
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
