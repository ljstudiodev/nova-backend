<?php

namespace App\Repositories\Contracts\User;

use App\DTO\Repository\User\UserCourseCompletedRepositoryDTO;
use App\DTO\Repository\User\UserCoursesRepositoryDTO;
use App\DTO\Repository\User\UserGroupsRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\DTO\Repository\User\UserSignatureRepositoryDTO;
use App\Enums\SubscriptionReasons;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function getUsers(UserRepositoryDTO $dtoUser): LengthAwarePaginator|Collection;
    public function getUserById(int $id): User;
    public function getProfile(int $id): User;
    public function simpleGetUserById(int $id): User;
    public function getUserByVoucher(string $voucher): ?User;
    public function getUserByEmail(string $email): ?User;
    public function getUsersByEmail(string $email): Collection;
    public function create(UserRepositoryDTO $dto): User;
    public function update(UserRepositoryDTO $dto, User $user): User;
    public function delete(User $user): void;
    public function hardDelete(User $user): void;
    public function createUserRoles(User $user, UserRolesRepositoryDTO $dto): void;
    public function syncUserRoles(User $user, UserRolesRepositoryDTO $dto): void;
    public function syncUserCourses(User $user, UserCoursesRepositoryDTO $dto): void;
    public function markCourseCompleted(User $user, UserCourseCompletedRepositoryDTO $dto): User;
    public function syncUserGroups(User $user, UserGroupsRepositoryDTO $dto): void;
    public function syncUserSignature(User $user, UserSignatureRepositoryDTO $dto): void;
    public function getUserCoursesCompleted(User $user): Collection;
    public function getUserTrailsCompleted(User $user): Collection;
    public function getUserExamAttemptPassed(User $user): Collection;
    public function getUserCoursesByCourseId(User $user, int $courseId): Collection;
    public function countUserCoursesCompleted(User $user): int;
    public function countUserTrailsCompleted(User $user): int;
    public function countUserExamAttemptsPassed(User $user): int;
    public function countUserExamAttemptsPassedWithMinScore(User $user, int $metric): int;
    public function countUserProgressDaily(User $user): int;
    public function getUserByIdWithTrashed(int $id): User;
    public function getOnlyTrashedUsers(int $id): User;
    public function restore(User $record): User;
    public function deleteUserSubscriptionsPublisher(User $user, ?SubscriptionReasons $reason = null): void;
    public function deleteUserSubscriptionsFollower(User $user, ?SubscriptionReasons $reason = null): void;
}
