<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\EntityRepositoryDTO;
use App\Models\Entity;
use App\Repositories\Contracts\EntityRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class EntityRepository implements EntityRepositoryInterface
{
    private Entity $entityModel;
    public function __construct(Entity $entityModel){
        $this->entityModel = $entityModel;
    }

    /**
     * @param EntityRepositoryDTO $dto
     * @return Entity
     */
    public function create(EntityRepositoryDTO $dto): Entity{
        return $this->entityModel->create($dto->toArray());
    }

    /**
     * @param EntityRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getEntities(EntityRepositoryDTO $dto): LengthAwarePaginator|Collection{
        $query = $this->entityModel
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%{$dto->name}%");
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param int $id
     * @return ?Entity
     */
    public function getEntityById(int $id): Entity{
        return $this->entityModel->findOrFail($id);
    }

    /**
     * @param EntityRepositoryDTO $dto
     * @param Entity $entity
     * @return Entity
     */
    public function update(EntityRepositoryDTO $dto, Entity $entity): Entity{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $entity->{$dbColumn} = $dbValue;
        }
        $entity->save();
        return $entity;
    }

    /**
     * @param Entity $entity
     * @return void
     */
    public function delete(Entity $entity): void{
        $entity->delete();
    }

    /**
     * @param int $id
     * @return Entity
     */
    public function getEntityByIdWithTrashed(int $id): Entity
    {
        return $this->entityModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Entity $record
     * @return Entity
     */
    public function restore(Entity $record): Entity
    {
        $record->restore();

        return $this->getEntityById($record->id);
    }
}
