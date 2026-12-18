<?php

namespace App\Repositories\Implementation\Achievement;

use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Repositories\Contracts\Achievement\AchievementCriteriaRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AchievementCriteriaRepository implements AchievementCriteriaRepositoryInterface
{
    private AchievementCriteria $model;
    private const RELATIONS = ['achievement', 'course', 'trail', 'training', 'exam'];
    /**
     * Create a new class instance.
     */
    public function __construct(AchievementCriteria $model)
    {
        $this->model = $model;
    }

    public function getAchievementCriteria(AchievementCriteriaRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->model
            ->with(self::RELATIONS)
            ->when($dto->achievement_id, function ($query) use ($dto) {
                if (is_array($dto->achievement_id)) {
                    $query->whereIn('achievement_id', $dto->achievement_id);
                } else {
                    $query->where('achievement_id', $dto->achievement_id);
                }
            })
            ->when($dto->metric, function ($query) use ($dto) {
                if (is_array($dto->metric)) {
                    $query->whereIn('metric', $dto->metric);
                } else {
                    $query->where('metric', $dto->metric);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto) {
                if (is_array($dto->course_id)) {
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->when($dto->trail_id, function ($query) use ($dto) {
                if (is_array($dto->trail_id)) {
                    $query->whereIn('trail_id', $dto->trail_id);
                } else {
                    $query->where('trail_id', $dto->trail_id);
                }
            })
            ->when($dto->training_id, function ($query) use ($dto) {
                if (is_array($dto->training_id)) {
                    $query->whereIn('training_id', $dto->training_id);
                } else {
                    $query->where('training_id', $dto->training_id);
                }
            })
            ->when($dto->exam_id, function ($query) use ($dto) {
                if (is_array($dto->exam_id)) {
                    $query->whereIn('exam_id', $dto->exam_id);
                } else {
                    $query->where('exam_id', $dto->exam_id);
                }
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection?->value ?? OrderDirection::ASC->value);

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getAchievementCriteriaById(int $id): AchievementCriteria
    {
        return $this->model
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(AchievementCriteriaRepositoryDTO $dto): AchievementCriteria
    {
        return $this->model->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(AchievementCriteriaRepositoryDTO $dto, AchievementCriteria $achievementCriteria): AchievementCriteria
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $achievementCriteria->{$dbColumn} = $dbValue;
        }
        $achievementCriteria->save();
        return $achievementCriteria->load(self::RELATIONS);
    }

    public function delete(AchievementCriteria $achievementCriteria): void
    {
        $achievementCriteria->delete();
    }

    public function addUserAchievement(UserAchievementRepositoryDTO $dto, Achievement $achievement): void
    {
        $achievement->users()->syncWithoutDetaching([$dto->user_id]);
    }

    /**
     * @param int $id
     * @return AchievementCriteria
     */
    public function getAchievementCriteriaByIdWithTrashed(int $id): AchievementCriteria
    {
        return $this->model->withTrashed()->findOrFail($id);
    }

    /**
     * @param AchievementCriteria $record
     * @return AchievementCriteria
     */
    public function restore(AchievementCriteria $record): AchievementCriteria
    {
        $record->restore();

        return $this->getAchievementCriteriaById($record->id);
    }
}
