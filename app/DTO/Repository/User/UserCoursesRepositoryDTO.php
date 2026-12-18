<?php

namespace App\DTO\Repository\User;

use Illuminate\Support\Str;

readonly class UserCoursesRepositoryDTO
{
    public function __construct(
        public array|int|null $courses
    ){}

    public static function fromArray(array|int|null $data): self{
        return new self(
            courses: $data ?? null
        );
    }

    public function toArray() : array|int|null{
        $syncData = [];

        foreach ($this->courses as $course) {
            if (is_array($course)) {
                $syncData[$course['course_id']] = [
                    'completed_at' => $course['completed_at'] ?? null,
                    'vendor_id' => $course['vendor_id'] ?? null,
                ];
            }
        }
        return $syncData;
    }
}
