<?php

namespace App\DTO\Response;

readonly class MostAcquiredCoursesResponseDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public int $courses_acquired,
        public ?string $thumbnail_path = null,
    ){}

    public static function fromQuery(object $data): self
    {
        return new self(
            id: $data->id,
            name: $data->name,
            courses_acquired: $data->courses_acquired,
            thumbnail_path: $data->thumbnail_path ?? null
        );
    }
}
