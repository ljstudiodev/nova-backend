<?php

namespace App\Services\Implementation;

use App\DTO\Repository\DashboardRepositoryDTO;
use App\DTO\Response\Dashboard\DashboardStatsDTO;
use App\DTO\Service\DashboardServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Repositories\Contracts\DashboardRepositoryInterface;
use App\Services\Contracts\DashboardServiceInterface;
use App\Validators\DashboardValidator;
use Illuminate\Support\Collection;

class DashboardService implements DashboardServiceInterface
{
    private DashboardRepositoryInterface $dashboardRepository;
    private DashboardValidator $validator;

    public function __construct(DashboardRepositoryInterface $dashboardRepository, DashboardValidator $validator)
    {
        $this->dashboardRepository = $dashboardRepository;
        $this->validator = $validator;
    }

    public function getStats(DashboardServiceDTO $dtoService): DashboardStatsDTO
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        return $this->dashboardRepository->getStats(DashboardRepositoryDTO::fromArray($dtoService->toArray()));
    }

    public function getEnrollmentsByRange(DashboardServiceDTO $dtoService): Collection
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        return $this->dashboardRepository->getEnrollmentsByRange(DashboardRepositoryDTO::fromArray($dtoService->toArray()));
    }

    public function getMostCompletedCourses(DashboardServiceDTO $dtoService): Collection
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        return $this->dashboardRepository->getMostCompletedCourses(DashboardRepositoryDTO::fromArray($dtoService->toArray()));
    }

    public function getUserActivityByRange(DashboardServiceDTO $dtoService): Collection
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        return $this->dashboardRepository->getUserActivityByRange(DashboardRepositoryDTO::fromArray($dtoService->toArray()));
    }
}
