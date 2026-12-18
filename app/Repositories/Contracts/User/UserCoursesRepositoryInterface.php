<?php

namespace App\Repositories\Contracts\User;

use App\DTO\Repository\Payment\PaymentSyncUserCourseRepositoryDTO;
use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\DTO\Response\User\UserCoursesResponseDTO;
use App\Models\User;
use App\Models\UserCoursePivot;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserCoursesRepositoryInterface
{
    public function getUserCoursesTrainings(UserCoursesFiltersRepositoryDTO $dto, int $userId): LengthAwarePaginator|Collection;
    public function getUserCourses(UserCoursesFiltersRepositoryDTO $dto, int $userId): LengthAwarePaginator|Collection;
    public function syncWithPayment(PaymentSyncUserCourseRepositoryDTO $dto): UserCoursePivot;
    public function getTrailFromUserCourses(UserCoursesFiltersRepositoryDTO $dto, User $user): \Illuminate\Database\Eloquent\Collection;
    public function getCompletedCourseIdsByUser(User $user): Collection;
    public function restoreUserCourse(UserCoursePivot $pivot): void;
    public function deleteByPayment(int $paymentId): int;
}
