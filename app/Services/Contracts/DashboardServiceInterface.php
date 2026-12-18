<?php

namespace App\Services\Contracts;

use App\DTO\Response\Dashboard\DashboardStatsDTO;
use App\DTO\Service\DashboardServiceDTO;
use Illuminate\Support\Collection;

interface DashboardServiceInterface
{
    public function getStats(DashboardServiceDTO $dtoService): DashboardStatsDTO;
    public function getEnrollmentsByRange(DashboardServiceDTO $dtoService): Collection;
    public function getMostCompletedCourses(DashboardServiceDTO $dtoService): Collection;
    public function getUserActivityByRange(DashboardServiceDTO $dtoService): Collection;
}
