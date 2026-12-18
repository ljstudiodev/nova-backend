<?php

namespace App\Services\Implementation\User;

use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\DTO\Service\User\UserCoursesServiceDTO;
use App\Enums\RulesToValidators\CustomRules;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;
use App\Services\Contracts\User\UserCourseServiceInterface;
use App\Validators\User\UserCourseValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserCourseService implements UserCourseServiceInterface
{
    private UserCoursesRepositoryInterface $userCoursesRepository;
    private UserCourseValidator $userCourseValidator;
    public function __construct(UserCoursesRepositoryInterface $userCoursesRepository, UserCourseValidator $userCourseValidator)
    {
        $this->userCoursesRepository = $userCoursesRepository;
        $this->userCourseValidator = $userCourseValidator;
    }

    /**
     * @param UserCoursesServiceDTO $dtoService
     * @param int $id
     * @return LengthAwarePaginator|Collection
     */
    public function getUserCoursesTrainings(UserCoursesServiceDTO $dtoService, int $id): LengthAwarePaginator|Collection
    {
        $this->userCourseValidator->validate(CustomRules::GET_USER_COURSES_TRAINING, $dtoService, $id);

        $dtoRepository = UserCoursesFiltersRepositoryDTO::fromArray($dtoService->toArray());
        $userTrainings = $this->userCoursesRepository->getUserCoursesTrainings($dtoRepository, $id);
        return $userTrainings;
    }

    /**
     * @param UserCoursesServiceDTO $dtoService
     * @param int $id
     * @return LengthAwarePaginator|Collection
     */
    public function getUserCourses(UserCoursesServiceDTO $dtoService, int $id): LengthAwarePaginator|Collection
    {
        $this->userCourseValidator->validate(CustomRules::GET_USER_COURSES, $dtoService, $id);

        $dtoRepository = UserCoursesFiltersRepositoryDTO::fromArray($dtoService->toArray());
        return $this->userCoursesRepository->getUserCourses($dtoRepository, $id);
    }
}
