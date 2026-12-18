<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\EntityRepositoryDTO;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface EntityRepositoryInterface
{
    public function create(EntityRepositoryDTO $dto): Entity;
    public function getEntities(EntityRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getEntityById(int $id): Entity;
    public function update(EntityRepositoryDTO $dto, Entity $entity): Entity;
    public function delete(Entity $entity): void;
    public function getEntityByIdWithTrashed(int $id): Entity;
    public function restore(Entity $record): Entity;
}
