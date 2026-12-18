<?php

namespace App\Services\Contracts;

use App\DTO\Service\GroupServiceDTO;
use App\Models\Group;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface GroupServiceInterface
{
    public function list(GroupServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Group;
    public function create(GroupServiceDTO $dtoService): Group;
    public function update(GroupServiceDTO $dtoService, int $id): Group;
    public function delete(int $id): void;
    public function restore(int $id): Group;
}
