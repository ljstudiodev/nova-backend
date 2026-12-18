<?php

namespace App\Actions\Implementation;

use App\Actions\Contracts\ResolveCourseSupervisorActionInterface;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\Enums\RoleNames;
use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;

class ResolveCourseSupervisorAction implements ResolveCourseSupervisorActionInterface
{
    private UserRepositoryInterface $userRepository;
    public function __construct(UserRepositoryInterface $userRepository){
        $this->userRepository = $userRepository;
    }

    public function execute(User $user): ?int{
        $filter = $user->customer_id
            ? ['customer_id' => $user->customer_id, 'role' => RoleNames::MANAGER->value]
            : ['tenant_id' => $user->tenant_id, 'role' => RoleNames::DIRECTOR->value];
        return $this->userRepository->getUsers(UserRepositoryDTO::fromArray($filter))->first()?->id;
    }
}
