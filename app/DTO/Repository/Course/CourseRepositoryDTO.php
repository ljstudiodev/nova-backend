<?php

namespace App\DTO\Repository\Course;

use App\Enums\OrderDirection;
use App\Traits\TracksSentFieldsTrait;
use App\Enums\TimeRange;

readonly class CourseRepositoryDTO
{
    use TracksSentFieldsTrait;

    public function __construct(
        public ?string $name,
        public int|array|null $training_id,
        public int|array|null $course_dependency_id,
        public ?int $user_id,
        public int|array|null $price,
        public int|array|null $workload,
        public int|array|null $created_by,
        public int|array|null $instructor_id,
        public int|array|null $supervisor_id,
        public int|array|null $entity_id,
        public int|array|null $tenant_id,
        public int|array|null $customer_id,
        public ?int $certificate_validity_months,
        public ?TimeRange $time_range,
        public ?bool $is_active,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public array|null $created_at,
        public array|null $updated_at,
        public ?string $content_visibility = null,
        public array $sent = []
    ){}

    public static function fromArray(array $data): self{
        return new self(
            name: $data['name'] ?? null,
            training_id: $data['training_id'] ?? null,
            course_dependency_id: $data['course_dependency_id'] ?? null,
            user_id: $data['user_id'] ?? null,
            price: $data['price'] ?? null,
            workload: $data['workload'] ?? null,
            created_by: $data['created_by'] ?? null,
            instructor_id: $data['instructor_id'] ?? null,
            supervisor_id: $data['supervisor_id'] ?? null,
            entity_id: $data['entity_id'] ?? null,
            tenant_id: $data['tenant_id'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            certificate_validity_months: $data['certificate_validity_months'] ?? null,
            time_range: $data['time_range'] ?? null,
            is_active: $data['is_active'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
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
            'certificate_validity_months' => $this->certificate_validity_months,
            'is_active' => $this->is_active,
        ];
    }
}
