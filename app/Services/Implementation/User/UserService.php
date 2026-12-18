<?php

namespace App\Services\Implementation\User;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\DTO\Repository\User\UserCourseCompletedRepositoryDTO;
use App\DTO\Repository\User\UserCoursesRepositoryDTO;
use App\DTO\Repository\User\UserGroupsRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Repository\User\UserRolesRepositoryDTO;
use App\DTO\Repository\User\UserSignatureRepositoryDTO;
use App\DTO\Service\User\UserServiceDTO;
use App\Enums\AchievementMetrics;
use App\Enums\RoleNames;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Events\SubscriptionUserCreateEvent;
use App\Events\SubscriptionUserEnrollmentEvent;
use App\Events\SubscriptionUserUpdateEvent;
use App\Events\UserAchievementMetricCheckEvent;
use App\Events\UserCertificateCreateEvent;
use App\Events\UserTrailCompletedEvent;
use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\User\UserServiceInterface;
use App\Validators\User\UserValidator;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserService implements UserServiceInterface
{
    private UserRepositoryInterface $userRepository;
    private UserValidator $userValidator;
    public function __construct(
        UserRepositoryInterface $userRepository,
        UserValidator $userValidator
    ){
        $this->userRepository = $userRepository;
        $this->userValidator = $userValidator;
    }

    /**
     * @param UserServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
    public function list(UserServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->userValidator->validate(CrudRules::GET, $dtoService);
        $dtoServiceArray = $dtoService->toArray();

        $role_names = null;

        if (is_array($dtoServiceArray['role'])) {
            foreach ($dtoServiceArray['role'] as $role_name) {
                $role_names[] = $role_name->value;
            }
        } else if ($dtoServiceArray['role']) {
            $role_names = $dtoServiceArray['role']->value;
        }

        $dtoServiceArray['role'] = $role_names;

        $dtoRepository = UserRepositoryDTO::fromArray($dtoServiceArray);

        return $this->userRepository->getUsers($dtoRepository);
    }

    /**
     * @param int $id
     * @return User
     */
    public function show(int $id): User
    {
        return $this->userRepository->getUserById($id);
    }

    /**
     * @param int $id
     * @return User
     */
    public function profile(int $id): User
    {
        return $this->userRepository->getProfile($id);
    }

    /**
     * @param UserServiceDTO $dtoService
     * @return User
     */
    public function create(UserServiceDTO $dtoService): User
    {
        $this->userValidator->validate(CrudRules::CREATE, $dtoService);

        return DB::transaction(function () use ($dtoService){
            $dtoRepository = UserRepositoryDTO::fromArray($dtoService->toArray());

            $user = $this->userRepository->create($dtoRepository);

            if ($dtoService->role){
                $this->userRepository->createUserRoles($user, UserRolesRepositoryDTO::fromArray($dtoService->role->value));
            }

            if ($dtoService->courses !== null){
                $courses = $dtoService->courses;

                if ($dtoService->voucher){
                    $vendor = $this->userRepository->getUserByVoucher($dtoService->voucher);
                    $courses = array_map(function ($course) use ($vendor) {
                        $course['vendor_id'] = $vendor->id;
                        return $course;
                    }, $courses);
                }

                $this->userRepository->syncUserCourses($user, UserCoursesRepositoryDTO::fromArray($courses));
            }

            if ($dtoService->groups !== null){
                $this->userRepository->syncUserGroups(
                    $user,
                    UserGroupsRepositoryDTO::fromArray($dtoService->groups)
                );
            }

            if ($dtoService->signature){
                $this->userRepository->syncUserSignature($user, UserSignatureRepositoryDTO::fromArray([
                    'signature' => $dtoService->signature
                ]));
            }

            SubscriptionUserCreateEvent::dispatch($user);

            event(new Registered($user));
            return $user;
        });
    }

    /**
     * @param UserServiceDTO $dtoService
     * @param int $id
     * @return User
     */
    public function update(UserServiceDTO $dtoService, int $id): User
    {
        $this->userValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $user = $this->userRepository->getUserById($id);
        $oldUser = clone $user;

        $dtoServiceArray = $dtoService->toUpdateArray();
        $dtoRepository = UserRepositoryDTO::fromArray($dtoServiceArray);

        return DB::transaction(function () use ($dtoRepository, $dtoService, $user, $oldUser){
            $user = $this->userRepository->update($dtoRepository, $user);

            if ($dtoService->role){
                $this->userRepository->syncUserRoles($user, UserRolesRepositoryDTO::fromArray($dtoService->role->value));
            }

            if ($dtoService->courses !== null){
                $courses = $dtoService->courses;

                if ($dtoService->voucher){
                    $vendor = $this->userRepository->getUserByVoucher($dtoService->voucher);
                    $courses = array_map(function ($course) use ($vendor) {
                        $course['vendor_id'] = $vendor->id;
                        return $course;
                    }, $courses);
                }

                $this->userRepository->syncUserCourses($user, UserCoursesRepositoryDTO::fromArray($courses));
                SubscriptionUserEnrollmentEvent::dispatch($user);
            }

            if ($dtoService->groups !== null){
                $this->userRepository->syncUserGroups($user, UserGroupsRepositoryDTO::fromArray($dtoService->groups));
            }

            if ($dtoService->signature){
                $this->userRepository->syncUserSignature($user, UserSignatureRepositoryDTO::fromArray([
                    'signature' => $dtoService->signature
                ]));
            }

            if ($this->mustUpdateSubscriptions($user, $oldUser)) {
                SubscriptionUserUpdateEvent::dispatch($user);
            }

            return $user;
        });
    }

    /**
     * @param UserServiceDTO $dtoService
     * @param int $id
     * @return void
     */
    public function setCompletedUserCourses(UserServiceDTO $dtoService, int $id): void
    {
        $this->userValidator->validate(CustomRules::UPDATE_USER_COURSE_COMPLETED, $dtoService, $id);
        $user = $this->userRepository->getUserById($id);

        $dtoRepository = UserCourseCompletedRepositoryDTO::fromArray($dtoService->courses);
        $this->userRepository->markCourseCompleted($user, $dtoRepository);

        UserAchievementMetricCheckEvent::dispatch([
            'user_id' => $id,
            'metric' => AchievementMetrics::COURSES_COMPLETED
        ]);

        UserTrailCompletedEvent::dispatch([
            'courses' => array_column($dtoService->courses, 'course_id'),
            'user' => $user
        ]);

        UserAchievementMetricCheckEvent::dispatch([
            'user_id' => $id,
            'metric' => AchievementMetrics::TRAININGS_COMPLETED
        ]);

        UserCertificateCreateEvent::dispatch([
            'course_ids' => array_column($dtoService->courses, 'course_id'),
            'user_id' => $user->id
        ]);
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $user = $this->userRepository->getUserById($id);
        $this->userRepository->delete($user);
    }

    /**
     * @param int $id
     * @return void
     */
    public function hardDelete(int $id)
    {
        $user = $this->userRepository->getOnlyTrashedUsers($id);
        DB::transaction(function () use ($user) {
            app(SubscriptionManagementActionInterface::class)->userDelete($user);
            $this->userRepository->hardDelete($user);
        });
    }

    /**
     * @param int $id
     * @return User
     * @throws ConflictHttpException
     */
    public function restore(int $id): User
    {
        $record = $this->userRepository->getUserByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("User $id is not deleted.");
        }

        if ($record->customer()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Customer of User $id is deleted. Restore the customer first.");
        }

        if ($record->tenant()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Tenant of User $id is deleted. Restore the tenant first.");
        }

        return $this->userRepository->restore($record);
    }

    private function mustUpdateSubscriptions(User $user, User $oldUser): bool{
        $oldRole = $oldUser->getRoleNames()->first();
        $newRole = $user->getRoleNames()->first();

        $oldCustomer = $oldUser->customer_id;
        $newCustomer = $user->customer_id;

        $oldTenant = $oldUser->tenant_id;
        $newTenant = $user->tenant_id;

        return $user->hasAnyRole([
                RoleNames::ADMIN->value,
                RoleNames::DEVELOPER->value,
                RoleNames::TRAINER->value,
                RoleNames::STUDENT->value,
                RoleNames::MANAGER->value,
                RoleNames::DIRECTOR->value,
            ]) && (
                $newCustomer !== $oldCustomer
                || $newRole !== $oldRole
                || $newTenant !== $oldTenant
            );
    }
}
