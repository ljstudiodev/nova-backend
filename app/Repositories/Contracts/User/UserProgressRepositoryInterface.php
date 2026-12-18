<?php

namespace App\Repositories\Contracts\User;

use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\Models\UserProgress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

Interface UserProgressRepositoryInterface
{
    public function getUserProgresses(UserProgressRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getUserProgressById(int $id): UserProgress;
    public function create(UserProgressRepositoryDTO $dto): UserProgress;
    public function update(UserProgressRepositoryDTO $dto, UserProgress $userProgress): UserProgress;
    public function delete(UserProgress $userProgress): void;
    public function getUserProgressByIdWithTrashed(int $id): UserProgress;
    public function restore(UserProgress $record): UserProgress;
}
