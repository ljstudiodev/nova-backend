<?php

namespace App\Services\Contracts\User;

use App\DTO\Service\User\UserServiceDTO;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserServiceInterface
{
    public function list(UserServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): User;
    public function profile(int $id): User;
    public function create(UserServiceDTO $dtoService): User;
    public function update(UserServiceDTO $dtoService, int $id): User;
    public function setCompletedUserCourses(UserServiceDTO $dtoService, int $id): void;
    public function delete(int $id);
    public function hardDelete(int $id);
    public function restore(int $id): User;
}
