<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\DashboardRepositoryDTO;
use App\DTO\Response\Dashboard\DashboardStatsDTO;
use Illuminate\Support\Collection;

interface DashboardRepositoryInterface
{
    public function getStats(DashboardRepositoryDTO $dto): DashboardStatsDTO;
    public function getEnrollmentsByRange(DashboardRepositoryDTO $dto): Collection;
    public function getMostCompletedCourses(DashboardRepositoryDTO $dto): Collection;
    public function getUserActivityByRange(DashboardRepositoryDTO $dto): Collection;
}
