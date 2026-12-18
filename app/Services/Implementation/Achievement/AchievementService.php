<?php

namespace App\Services\Implementation\Achievement;

use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\Achievement;
use App\Repositories\Contracts\Achievement\AchievementRepositoryInterface;
use App\Services\Contracts\Achievement\AchievementServiceInterface;
use App\Validators\Achievement\AchievementValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AchievementService implements AchievementServiceInterface
{
   private AchievementRepositoryInterface $repository;
   private AchievementValidator $validator;
    public function __construct(AchievementRepositoryInterface $repository, AchievementValidator $validator)
    {
        $this->repository = $repository;
        $this->validator = $validator;
    }

    public function list(AchievementServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = AchievementRepositoryDTO::fromArray($dtoService->toArray());
        return $this->repository->getAchievements($dtoRepository);
    }

    public function show(int $id): Achievement
    {
        return $this->repository->getAchievementById($id);
    }

    public function create(AchievementServiceDTO $dtoService): Achievement
    {
        $this->validator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = AchievementRepositoryDTO::fromArray($dtoService->toArray());
        return $this->repository->create($dtoRepository);
    }

    public function update(AchievementServiceDTO $dtoService, int $id): Achievement
    {
        $this->validator->validate(CrudRules::UPDATE, $dtoService, $id);
        $dtoRepository = AchievementRepositoryDTO::fromArray($dtoService->toUpdateArray());
        $achievement = $this->repository->getAchievementById($id);
        return $this->repository->update($dtoRepository, $achievement);
    }

    public function updateSeenAt(AchievementServiceDTO $dtoService, int $id): Achievement
    {
        $achievement = $this->repository->getAchievementById($id);
        $this->validator->validate(CustomRules::UPDATE_SEEN_AT, $dtoService, $achievement->id);
        return $this->repository->syncAchievementUsers(UserAchievementRepositoryDTO::fromArray([
            'user_id' => $dtoService->user_id,
            'achievement_id' => $id,
            'seen_at' => $dtoService->seen_at,
        ]), $achievement);
    }

    public function delete(int $id): void
    {
        $achievement = $this->repository->getAchievementById($id);
        $this->repository->delete($achievement);
    }

    /**
     * @param int $id
     * @return Achievement
     * @throws ConflictHttpException
     */
    public function restore(int $id): Achievement
    {
        $record = $this->repository->getAchievementByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Achievement $id is not deleted.");
        }

        return $this->repository->restore($record);
    }
}
