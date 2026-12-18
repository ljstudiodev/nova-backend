<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\GroupRepositoryDTO;
use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface GroupRepositoryInterface
{
    public function create(GroupRepositoryDTO $dto): Group;
    public function getGroups(GroupRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getGroupById(int $id): Group;
    public function update(GroupRepositoryDTO $dto, Group $group): Group;
    public function delete(Group $group): void;
    public function getGroupByIdWithTrashed(int $id): Group;
    public function restore(Group $record): Group;
}
