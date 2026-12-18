<?php

namespace App\Services\Contracts\Course;

use App\DTO\Service\Course\CoursesByUserPreferencesServiceDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CoursesByUserPreferenceServiceInterface
{
    public function list(CoursesByUserPreferencesServiceDTO $dtoService): Collection|LengthAwarePaginator;
}
