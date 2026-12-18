<?php

namespace App\Services\Contracts\User;

use App\DTO\Service\User\UserCoursesServiceDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserCourseServiceInterface
{
    public function getUserCoursesTrainings(UserCoursesServiceDTO $dtoService, int $id): LengthAwarePaginator|Collection;
    public function getUserCourses(UserCoursesServiceDTO $dtoService, int $id): LengthAwarePaginator|Collection;
}
