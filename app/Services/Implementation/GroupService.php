<?php

namespace App\Services\Implementation;

use App\DTO\Repository\GroupRepositoryDTO;
use App\DTO\Service\GroupServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Services\Contracts\GroupServiceInterface;
use App\Validators\GroupValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GroupService implements GroupServiceInterface
{
    private GroupRepositoryInterface $groupRepository;
    private GroupValidator $groupValidator;
    public function __construct(GroupRepositoryInterface $groupRepository, GroupValidator $groupValidator){
        $this->groupRepository = $groupRepository;
        $this->groupValidator = $groupValidator;
    }

    public function list(GroupServiceDTO $dtoService): Collection|LengthAwarePaginator{
        $this->groupValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = GroupRepositoryDTO::fromArray($dtoService->toArray());
        return $this->groupRepository->getGroups($dtoRepository);
    }

    public function show(int $id): Group
    {
        return $this->groupRepository->getGroupById($id);
    }

    public function create(GroupServiceDTO $dtoService): Group
    {
        $this->groupValidator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = GroupRepositoryDTO::fromArray($dtoService->toArray());
        return $this->groupRepository->create($dtoRepository);
    }

    public function update(GroupServiceDTO $dtoService, int $id): Group{
        $this->groupValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        $group = $this->groupRepository->getGroupById($id);

        $dtoRepository = GroupRepositoryDTO::fromArray($dtoService->toArray());
        return $this->groupRepository->update($dtoRepository, $group);
    }

    public function delete(int $id): void
    {
        $group = $this->groupRepository->getGroupById($id);
        $this->groupRepository->delete($group);
    }

    /**
     * @param int $id
     * @return Group
     * @throws ConflictHttpException
     */
    public function restore(int $id): Group
    {
        $record = $this->groupRepository->getGroupByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Group $id is not deleted.");
        }

        return $this->groupRepository->restore($record);
    }
}
