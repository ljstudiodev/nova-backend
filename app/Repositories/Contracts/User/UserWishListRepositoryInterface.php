<?php

namespace App\Repositories\Contracts\User;

use App\DTO\Repository\User\UserWishListRepositoryDTO;
use App\Models\UserWishList;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserWishListRepositoryInterface
{
    public function getWishLists(UserWishListRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getWishListById(int $id): UserWishList;
    public function create(UserWishListRepositoryDTO $dto): UserWishList;
    public function delete(UserWishList $userWishList): void;
    public function getWishListByIdWithTrashed(int $id): UserWishList;
    public function restore(UserWishList $record): UserWishList;
}
