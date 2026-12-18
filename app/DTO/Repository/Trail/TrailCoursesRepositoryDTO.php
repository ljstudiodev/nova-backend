<?php

namespace App\DTO\Repository\Trail;

readonly class TrailCoursesRepositoryDTO
{
    public function __construct(
        public ?array $courses,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            courses: $data ?? [],
        );
    }

    public function toArray(): array{
        $coursesSyncArray = [];
        foreach ($this->courses as $course){
            $coursesSyncArray[$course['course_id']] = ['order' => $course['order']];
        }
        return $coursesSyncArray;
    }
}
