<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\GroupRepositoryDTO;
use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class GroupRepository implements GroupRepositoryInterface
{
    private Group $groupModel;
    /**
     * Create a new class instance.
     */
    public function __construct(Group $groupModel)
    {
        $this->groupModel = $groupModel;
    }

    /**
     * @param GroupRepositoryDTO $dto
     * @return Group
     */
    public function create(GroupRepositoryDTO $dto): Group{
        return $this->groupModel->create($dto->toArray());
    }

    /**
     * @param GroupRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getGroups(GroupRepositoryDTO $dto): LengthAwarePaginator|Collection{
        $query = $this->groupModel
            ->when($dto->name, function ($query) use ($dto){
                return $query->where('name', 'LIKE', "%$dto->name%");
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
     * @return Group
     */
    public function getGroupById(int $id): Group{
        return $this->groupModel->findOrFail($id);
    }

    /**
     * @param GroupRepositoryDTO $dto
     * @return Group
     */
    public function update(GroupRepositoryDTO $dto, Group $group): Group{
        $data = $dto->toArray();
        foreach ($data as $dbColumn => $dbValue){
            $group->{$dbColumn} = $dbValue ?? $group->{$dbColumn};
        }
        $group->save();
        return $group;
    }

    /**
     * @param Group $group
     * @return void
     */
    public function delete(Group $group): void{
        $group->delete();
    }

    /**
     * @param int $id
     * @return Group
     */
    public function getGroupByIdWithTrashed(int $id): Group
    {
        return $this->groupModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Group $record
     * @return Group
     */
    public function restore(Group $record): Group
    {
        $record->restore();

        return $this->getGroupById($record->id);
    }
}
