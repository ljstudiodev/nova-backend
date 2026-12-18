<?php

namespace App\Services\Contracts\Course;

use App\DTO\Service\Course\CourseServiceDTO;
use App\Models\Course;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CourseServiceInterface
{
    public function list(CourseServiceDTO $dtoService): LengthAwarePaginator|Collection;
    public function getMostAcquiredCourses(CourseServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(CourseServiceDTO $dtoService, int $id): Course;
    public function create(CourseServiceDTO $dtoService): Course;
    public function update(CourseServiceDTO $dtoService, int $id): Course;
    public function delete(int $id): void;
    public function restore(int $id): Course;
}
