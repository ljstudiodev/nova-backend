<?php

namespace App\DTO\Repository\User;

use Carbon\Carbon;

readonly class UserCourseCompletedRepositoryDTO
{
    public function __construct(
        public array $courseIds
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            courseIds: array_column($data, 'course_id')
        );
    }
}
