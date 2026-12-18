<?php

namespace App\DTO\Response\User;

readonly class UserCoursesTrainingsResponseDTO
{
    public function __construct(
        public int $user_id,
        public int $training_id,
        public string $training_name,
        public int $course_id,
        public string $course_name,
        public int $course_price,
        public ?string $thumbnail_path = null
    ){}

    public static function fromQuery(object $data): self
    {
        return new self(
            user_id: $data->user_id,
            training_id: $data->training_id,
            training_name: $data->training_name,
            course_id: $data->course_id,
            course_name: $data->course_name,
            course_price: $data->course_price,
            thumbnail_path: $data->thumbnail_path ?? null
        );
    }
}
