<?php

namespace App\Services\Implementation\User;

use App\DTO\Repository\User\UserWishListRepositoryDTO;
use App\DTO\Service\User\UserWishListServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\UserWishList;
use App\Repositories\Contracts\User\UserWishListRepositoryInterface;
use App\Services\Contracts\User\UserWishListServiceInterface;
use App\Validators\User\UserWishListValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserWishListService implements UserWishListServiceInterface
{
    private UserWishListRepositoryInterface $userWishListRepository;
    private UserWishListValidator $userWishListValidator;
    public function __construct(UserWishListRepositoryInterface $userWishListRepository, UserWishListValidator $userWishListValidator)
    {
        $this->userWishListRepository = $userWishListRepository;
        $this->userWishListValidator = $userWishListValidator;
    }

    public function list(UserWishListServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->userWishListValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = UserWishListRepositoryDTO::fromArray($dtoService->toArray());
        return $this->userWishListRepository->getWishLists($dtoRepository);
    }

    public function show(int $id): UserWishList
    {
        return $this->userWishListRepository->getWishListById($id);
    }

    public function create(UserWishListServiceDTO $dtoService): UserWishList
    {
        $this->userWishListValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = UserWishListRepositoryDTO::fromArray($dtoService->toArray());
        return $this->userWishListRepository->create($dtoRepository);
    }

    public function delete(int $id): void
    {
        $userWishList = $this->userWishListRepository->getWishListById($id);
        $this->userWishListRepository->delete($userWishList);
    }

    /**
     * @param int $id
     * @return UserWishList
     * @throws ConflictHttpException
     */
    public function restore(int $id): UserWishList
    {
        $record = $this->userWishListRepository->getWishListByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("UserWishList $id is not deleted.");
        }

        if ($record->course()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Course of UserWishList $id is deleted. Restore the course first.");
        }

        return $this->userWishListRepository->restore($record);
    }
}
