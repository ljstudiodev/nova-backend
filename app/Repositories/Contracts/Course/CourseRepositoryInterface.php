<?php

namespace App\Repositories\Contracts\Course;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\Models\Course;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CourseRepositoryInterface
{
    public function create(CourseRepositoryDTO $dto): Course;
    public function getCourses(CourseRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getMostAcquiredCourses(CourseRepositoryDTO $dto): LengthAwarePaginator;
    public function getCourseById(int $id): Course;
    public function showCourseById(CourseRepositoryDTO $dto, int $id): Course;
    public function update(CourseRepositoryDTO $dto, Course $course): Course;
    public function delete(Course $course): void;
    public function getCourseByIdWithTrashed(int $id): Course;
    public function restore(Course $course): Course;
}
