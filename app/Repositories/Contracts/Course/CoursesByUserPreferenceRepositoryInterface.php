<?php

namespace App\Repositories\Contracts\Course;

use App\DTO\Repository\Course\CoursesByUserPreferencesRepositoryDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CoursesByUserPreferenceRepositoryInterface
{
    public function getCourses(CoursesByUserPreferencesRepositoryDTO $dto): LengthAwarePaginator|Collection;
}
