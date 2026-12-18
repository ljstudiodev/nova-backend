<?php

namespace App\Services\Contracts\User;

use App\DTO\Service\User\UserWishListServiceDTO;
use App\Models\UserWishList;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserWishListServiceInterface
{
    public function list(UserWishListServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): UserWishList;
    public function create(UserWishListServiceDTO $dtoService): UserWishList;
    public function delete(int $id): void;
    public function restore(int $id): UserWishList;
}
