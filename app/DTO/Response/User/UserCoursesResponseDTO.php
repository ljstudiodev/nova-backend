<?php

namespace App\DTO\Response\User;

readonly class UserCoursesResponseDTO
{
    public function __construct(
        public int $user_id,
        public int $course_id,
        public ?int $vendor_id,
        public ?string $course_name,
        public ?int $course_price,
        public ?string $completed_at,
        public bool $is_completed,
        public string $created_at,
        public string $updated_at,
        public ?int $exam_id = null,
        public ?string $exam_name = null,
        public ?bool $exam_is_active = null,
        public ?string $thumbnail_path = null
    ){}

    public static function fromQuery(object $data): self
    {
        return new self(
            user_id: $data->user_id,
            course_id: $data->course_id,
            vendor_id: $data->vendor_id ?? null,
            course_name: $data->course_name ?? null,
            course_price: $data->course_price ?? null,
            completed_at: $data->completed_at ?? null,
            is_completed: ($data->completed_at ?? null) !== null,
            created_at: $data->created_at,
            updated_at: $data->updated_at,
            exam_id: $data->exam_id ?? null,
            exam_name: $data->exam_name ?? null,
            exam_is_active: isset($data->exam_is_active) ? (bool) $data->exam_is_active : null,
            thumbnail_path: $data->thumbnail_path ?? null
        );
    }
}
