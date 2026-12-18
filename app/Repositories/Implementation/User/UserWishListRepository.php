<?php

namespace App\Repositories\Implementation\User;

use App\DTO\Repository\User\UserWishListRepositoryDTO;
use App\Models\UserWishList;
use App\Repositories\Contracts\User\UserWishListRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class UserWishListRepository implements UserWishListRepositoryInterface
{
    private UserWishList $userWishListModel;
    private const RELATIONS = ['user', 'course'];
    public function __construct(UserWishList $userWishListModel)
    {
        $this->userWishListModel = $userWishListModel;
    }

    public function getWishLists(UserWishListRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->userWishListModel
            ->with(self::RELATIONS)
            ->when($dto->user_id, function ($query) use ($dto){
                $query->where('user_id', $dto->user_id);
            })
            ->when($dto->course_id, function ($query) use ($dto){
                if (is_array($dto->course_id)) {
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection?->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getWishListById(int $id): UserWishList
    {
        return $this->userWishListModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(UserWishListRepositoryDTO $dto): UserWishList
    {
        return $this->userWishListModel->create($dto->toArray())->load(self::RELATIONS);
    }

    public function delete(UserWishList $userWishList): void
    {
        $userWishList->delete();
    }

    /**
     * @param int $id
     * @return UserWishList
     */
    public function getWishListByIdWithTrashed(int $id): UserWishList
    {
        return $this->userWishListModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param UserWishList $record
     * @return UserWishList
     */
    public function restore(UserWishList $record): UserWishList
    {
        $record->restore();

        return $this->getWishListById($record->id);
    }
}
