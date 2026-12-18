<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\Trail\TrailCoursesRepositoryDTO;
use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\Models\Trail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TrailRepositoryInterface
{
    public function create(TrailRepositoryDTO $dto): Trail;
    public function getTrails(TrailRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getTrailById(int $id): Trail;
    public function update(TrailRepositoryDTO $dto, Trail $trail): Trail;
    public function delete(Trail $trail): void;
    public function syncTrailCourses(TrailCoursesRepositoryDTO $dto, Trail $trail): void;
    public function getTrailByIdWithTrashed(int $id): Trail;
    public function restore(Trail $record): Trail;
}
