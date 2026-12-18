<?php

namespace App\Services\Implementation\Achievement;

use App\Actions\Contracts\AchievementCriteriaValueActionInterface;
use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\AchievementCriteria;
use App\Repositories\Contracts\Achievement\AchievementCriteriaRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Contracts\Achievement\AchievementCriteriaServiceInterface;
use App\Validators\Achievement\AchievementCriteriaValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AchievementCriteriaService implements AchievementCriteriaServiceInterface
{
    private AchievementCriteriaRepositoryInterface $repository;
    private AchievementCriteriaValidator $validator;
    private UserRepositoryInterface $userRepository;
    private AchievementCriteriaValueActionInterface $criteriaValueAction;
    public function __construct(
        AchievementCriteriaRepositoryInterface $repository,
        AchievementCriteriaValidator $validator,
        UserRepositoryInterface $userRepository,
        AchievementCriteriaValueActionInterface $criteriaValueAction
    ){
        $this->repository = $repository;
        $this->validator = $validator;
        $this->userRepository = $userRepository;
        $this->criteriaValueAction = $criteriaValueAction;
    }

    public function list(AchievementCriteriaServiceDTO $dtoService): LengthAwarePaginator|Collection
    {
        $this->validator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = AchievementCriteriaRepositoryDTO::fromArray($dtoService->toArray());
        return $this->repository->getAchievementCriteria($dtoRepository);
    }

    public function show(int $id): AchievementCriteria
    {
        return $this->repository->getAchievementCriteriaById($id);
    }

    public function create(AchievementCriteriaServiceDTO $dtoService): AchievementCriteria
    {
        $this->validator->validate(CrudRules::CREATE, $dtoService);
        $dtoRepository = AchievementCriteriaRepositoryDTO::fromArray($dtoService->toArray());
        return $this->repository->create($dtoRepository);
    }

    public function update(AchievementCriteriaServiceDTO $dtoService, int $id): AchievementCriteria
    {
        $criteria = $this->repository->getAchievementCriteriaById($id);
        $this->validator->validate(CrudRules::UPDATE, $dtoService, $id, $criteria);
        $dtoRepository = AchievementCriteriaRepositoryDTO::fromArray($dtoService->toUpdateArray());
        return $this->repository->update($dtoRepository, $criteria);
    }

    public function delete(int $id): void
    {
        $criteria = $this->repository->getAchievementCriteriaById($id);
        $this->repository->delete($criteria);
    }

    /**
     * O evento de uma métrica só diz quais conquistas reavaliar: cada uma é concedida
     * apenas quando todos os seus critérios, de qualquer métrica, estão atendidos.
     */
    public function addUserAchievement(UserAchievementServiceDTO $dtoService): void
    {
        $this->validator->validate(CustomRules::ADD_USER_ACHIEVEMENTS, $dtoService);

        $metricCriteria = $this->repository->getAchievementCriteria(AchievementCriteriaRepositoryDTO::fromArray([
            'metric' => $dtoService->metric->value,
            'perPage' => 'all',
        ]));

        if ($metricCriteria->isEmpty()) {
            return;
        }

        $user = $this->userRepository->simpleGetUserById($dtoService->user_id);
        // Conquista inativa (ou excluída) não é concedida, como o progresso já a ignora.
        $achievementIds = $metricCriteria
            ->filter(fn (AchievementCriteria $criterion) => $criterion->achievement?->is_active)
            ->pluck('achievement_id')
            ->unique()
            ->diff($user->achievements()->pluck('achievements.id'))
            ->values()
            ->all();

        // Lista vazia não filtraria nada no repositório.
        if (!$achievementIds) {
            return;
        }

        $criteria = $this->repository->getAchievementCriteria(AchievementCriteriaRepositoryDTO::fromArray([
            'achievement_id' => $achievementIds,
            'perPage' => 'all',
        ]));
        $values = $this->criteriaValueAction->currentValues($user, $criteria);

        foreach ($criteria->groupBy('achievement_id') as $achievementId => $rules) {
            $achievement = $rules->first()->achievement;
            $allMet = $rules->every(fn (AchievementCriteria $criterion) =>
                $this->criteriaValueAction->isMet($criterion, $values[$criterion->id]));

            // $achievement é null quando a conquista foi excluída.
            if ($achievement && $allMet) {
                $this->repository->addUserAchievement(
                    UserAchievementRepositoryDTO::fromArray([
                        'user_id' => $dtoService->user_id,
                        'achievement_id' => $achievementId,
                    ]), $achievement
                );
            }
        }
    }

    /**
     * @param int $id
     * @return AchievementCriteria
     * @throws ConflictHttpException
     */
    public function restore(int $id): AchievementCriteria
    {
        $record = $this->repository->getAchievementCriteriaByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("AchievementCriteria $id is not deleted.");
        }

        if ($record->achievement()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Achievement of AchievementCriteria $id is deleted. Restore the achievement first.");
        }

        return $this->repository->restore($record);
    }
}
