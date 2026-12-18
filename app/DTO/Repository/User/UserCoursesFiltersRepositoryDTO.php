<?php

namespace App\DTO\Repository\User;

readonly class UserCoursesFiltersRepositoryDTO
{
    public function __construct(
        public int|array|null $course_id,
        public ?int $vendor_id,
        public ?array $completed_at,
        public int|string|null $perPage,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            course_id: $data['course_id'] ?? null,
            vendor_id: $data['vendor_id'] ?? null,
            completed_at: $data['completed_at'] ?? null,
            perPage: $data['perPage'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'course_id' => $this->course_id,
            'vendor_id' => $this->vendor_id,
            'completed_at' => $this->completed_at,
        ];
    }
}
