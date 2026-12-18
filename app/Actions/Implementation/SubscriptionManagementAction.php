<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\SubscriptionManagementActionInterface;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\DTO\Service\SubscriptionServiceDTO;
use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\User;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\SubscriptionServiceInterface;
use Illuminate\Support\Collection;

class SubscriptionManagementAction implements SubscriptionManagementActionInterface
{
    private UserRepositoryInterface $userRepository;
    private SubscriptionServiceInterface $subscriptionService;
    public function __construct(UserRepositoryInterface $userRepository, SubscriptionServiceInterface $subscriptionService){
        $this->userRepository = $userRepository;
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * @param User $user
     * @return void
     */
    public function userCreate(User $user): void{
        $this->userRepository->deleteUserSubscriptionsPublisher($user);
        $this->userRepository->deleteUserSubscriptionsFollower($user);

        $this->subscribeFollowers($user);
        $this->subscribeForPublisher($user);
        $this->subscribeForCourseEnrollment($user);
    }

    /**
     * @param User $updatedUser
     * @return void
     */
    public function userUpdate(User $updatedUser):void {
        $this->userRepository->deleteUserSubscriptionsPublisher($updatedUser);
        $this->userRepository->deleteUserSubscriptionsFollower($updatedUser);

        $this->subscribeFollowers($updatedUser);
        $this->subscribeForPublisher($updatedUser);
        $this->subscribeForCourseEnrollment($updatedUser);
    }

    /**
     * @param User $deletedUser
     * @return void
     */
    public function userDelete(User $deletedUser): void
    {
        $this->userRepository->deleteUserSubscriptionsPublisher($deletedUser);
        $this->userRepository->deleteUserSubscriptionsFollower($deletedUser);
    }

    /**
     * @param User $enrolledUser
     * @return void
     */
    public function userEnrollment(User $enrolledUser): void
    {
        $this->userRepository->deleteUserSubscriptionsPublisher($enrolledUser, SubscriptionReasons::COURSE_ENROLLMENT);
        $this->userRepository->deleteUserSubscriptionsFollower($enrolledUser, SubscriptionReasons::COURSE_ENROLLMENT);

        $this->subscribeForCourseEnrollment($enrolledUser);
    }

    /**
     * @param User $publisher
     * @return Collection
     */
    private function followersOf(User $publisher): Collection
    {
        if ($publisher->hasRole(RoleNames::DEVELOPER->value)){

            $filter = [
                'role' => [
                    RoleNames::ADMIN->value,
                    RoleNames::DEVELOPER->value
                ],
            ];

        } else if ($publisher->hasRole(RoleNames::ADMIN->value)){

            $filter = [
                'role' => [
                    RoleNames::ADMIN->value,
                    RoleNames::STUDENT->value,
                    RoleNames::TRAINER->value,
                    RoleNames::MANAGER->value,
                    RoleNames::DIRECTOR->value
                ]
            ];

        } elseif ($publisher->hasRole(RoleNames::DIRECTOR->value)) {

            $filter = [
                'role' => [
                    RoleNames::STUDENT->value,
                    RoleNames::TRAINER->value,
                    RoleNames::MANAGER->value,
                    RoleNames::DIRECTOR->value
                ],
            ];

            if (!$publisher->tenant?->is_default) {
                $filter['tenant_id'] = $publisher->tenant_id;
            }

        } elseif ($publisher->hasRole(RoleNames::MANAGER->value) && $publisher->customer_id) {

            $filter = ['role' => [RoleNames::STUDENT->value, RoleNames::TRAINER->value, RoleNames::MANAGER->value], 'customer_id' => $publisher->customer_id];

        } else {
            return collect();
        }

        return $this->userRepository
            ->getUsers(UserRepositoryDTO::fromArray(array_merge($filter, ['perPage' => 'all'])))
            ->reject(fn ($follower) => $follower->id === $publisher->id);
    }

    /**
     * @param User $follower
     * @return Collection
     */
    private function publishersOf(User $follower): Collection
    {
        if ($follower->hasRole(RoleNames::DEVELOPER->value)){
            $filter = [
                'role' => RoleNames::DEVELOPER->value
            ];
        }

        else if ($follower->hasRole(RoleNames::ADMIN->value)){
            $filter = [
                'role' => [
                    RoleNames::ADMIN->value,
                    RoleNames::DEVELOPER->value
                ]
            ];
        }

        else if ($follower->hasRole(RoleNames::DIRECTOR->value)) {
            $filter = [
                'role' => [
                    RoleNames::DIRECTOR->value,
                ],
                'tenant_id' => $follower->tenant?->is_default
                    ? $follower->tenant_id
                    : [$follower->tenant_id, app(TenantRepositoryInterface::class)->getDefaultTenant()?->id]
            ];
        }

        elseif ($follower->hasRole(RoleNames::MANAGER->value)) {
            $filter = [
                'role' => [
                    RoleNames::DIRECTOR->value,
                    RoleNames::MANAGER->value
                ],
                'tenant_id' => $follower->tenant?->is_default
                    ? $follower->tenant_id
                    : [$follower->tenant_id, app(TenantRepositoryInterface::class)->getDefaultTenant()?->id]
            ];
        }

        else if ($follower->hasRole(RoleNames::TRAINER->value)) {
            $filter = [
                'role' => [
                    RoleNames::DIRECTOR->value,
                    RoleNames::MANAGER->value
                ],
                'tenant_id' => $follower->tenant?->is_default
                    ? $follower->tenant_id
                    : [$follower->tenant_id, app(TenantRepositoryInterface::class)->getDefaultTenant()?->id]
            ];
        }

        else {
            $filter = [
                'role' => [
                    RoleNames::DIRECTOR->value,
                    RoleNames::MANAGER->value,
                ],
                'tenant_id' => $follower->tenant?->is_default
                    ? $follower->tenant_id
                    : [$follower->tenant_id, app(TenantRepositoryInterface::class)->getDefaultTenant()?->id]
            ];
        }

        $instanceUsers = $this->userRepository
            ->getUsers(UserRepositoryDTO::fromArray(array_merge($filter, ['perPage' => 'all'])))
            ->reject(function ($publisher) use ($follower){
                if ($publisher->id === $follower->id){
                    return  true;
                }

                else if($publisher->hasRole(RoleNames::MANAGER->value)){
                    return $publisher->customer_id !== $follower->customer_id;
                }

                return false;
            });

        $adminUsers = $this->userRepository
            ->getUsers(UserRepositoryDTO::fromArray([
                'role' => match (true) {
                    $follower->hasRole(RoleNames::DEVELOPER->value) => RoleNames::DEVELOPER->value,
                    $follower->hasRole(RoleNames::ADMIN->value) => [RoleNames::ADMIN->value, RoleNames::DEVELOPER->value],
                    default => RoleNames::ADMIN->value,
                },
                'perPage' => 'all'
            ]))
            ->reject(fn ($publisher) => $publisher->id === $follower->id);

        return $adminUsers->merge($instanceUsers);
    }

    private function subscribeFollowers(User $publisher): void
    {
        $reason = $publisher->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])
            ? SubscriptionReasons::ADMIN_GLOBAL->value
            : SubscriptionReasons::INSTANCE_ADMIN->value;

        foreach ($this->followersOf($publisher) as $follower) {
            $this->subscriptionService->create(SubscriptionServiceDTO::fromArray([
                'subscriber_id' => $follower->id,
                'publisher_id'  => $publisher->id,
                'reason'        => $reason,
            ]));
        }
    }

    private function subscribeForPublisher(User $follower): void
    {
        foreach ($this->publishersOf($follower) as $publisher) {
            $reason = $publisher->hasAnyRole([RoleNames::ADMIN->value, RoleNames::DEVELOPER->value])
                ? SubscriptionReasons::ADMIN_GLOBAL->value
                : SubscriptionReasons::INSTANCE_ADMIN->value;

            $this->subscriptionService->create(SubscriptionServiceDTO::fromArray([
                'subscriber_id' => $follower->id,
                'publisher_id'  => $publisher->id,
                'reason'        => $reason,
            ]));
        }
    }

    private function subscribeForCourseEnrollment(User $user): void{

        $user->courses->pluck('instructor_id')
            ->filter()
            ->unique()
            ->reject(fn ($instructorId) => $instructorId === $user->id)
            ->each(function ($instructorId) use ($user){
            $this->subscriptionService->create(SubscriptionServiceDTO::fromArray([
                'subscriber_id' => $user->id,
                'publisher_id'  => $instructorId,
                'reason'        => SubscriptionReasons::COURSE_ENROLLMENT->value,
            ]));
        });
    }
}
