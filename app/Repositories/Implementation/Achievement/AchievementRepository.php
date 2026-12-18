<?php

namespace App\Repositories\Implementation\Achievement;

use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Achievement;
use App\Repositories\Contracts\Achievement\AchievementRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AchievementRepository implements AchievementRepositoryInterface
{
    private Achievement $model;
    private const RELATIONS = ['createdBy.roles', 'criteria'];
    public function __construct(Achievement $model){
        $this->model = $model;
    }

    public function getAchievements(AchievementRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->model
            ->with(self::RELATIONS)
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'like', "%$dto->name%");
            })
            ->when($dto->created_by, function ($query) use ($dto) {
                if (is_array($dto->created_by)) {
                    $query->whereIn('created_by', $dto->created_by);
                } else {
                    $query->where('created_by', $dto->created_by);
                }
            })
            ->when($dto->family_key, function ($query) use ($dto) {
                $query->where('family_key', "like", "%$dto->family_key%");
            })
            ->when($dto->level, function ($query) use ($dto) {
                if (is_array($dto->level)) {
                    $query->whereIn('level', $dto->level);
                } else {
                    $query->where('level', $dto->level);
                }
            })
            ->when($dto->icon_key, function ($query) use ($dto) {
                if (is_array($dto->icon_key)) {
                    $query->whereIn('icon_key', $dto->icon_key);
                } else {
                    $query->where('icon_key', $dto->icon_key);
                }
            })
            ->when($dto->background_color, function ($query) use ($dto) {
                if (is_array($dto->background_color)) {
                    $query->whereIn('background_color', $dto->background_color);
                } else {
                    $query->where('background_color', $dto->background_color);
                }
            })
            ->when($dto->is_active, function ($query) use ($dto) {
                $query->where('is_active', $dto->is_active);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection?->value ?? OrderDirection::ASC->value);

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);

    }

    public function getAchievementById(int $id): Achievement
    {
        return $this->model
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(AchievementRepositoryDTO $dto): Achievement
    {
        return $this->model->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(AchievementRepositoryDTO $dto, Achievement $achievement): Achievement
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue){
            $achievement->{$dbColumn} = $dbValue;
        }
        $achievement->save();
        return $achievement->load(self::RELATIONS);
    }

    public function syncAchievementUsers(UserAchievementRepositoryDTO $dto, Achievement $achievement): Achievement{
        $achievement->users()->updateExistingPivot($dto->user_id,[
            'seen_at' => $dto->seen_at
        ]);

        return $achievement->load(self::RELATIONS);
    }

    public function delete(Achievement $achievement): void
    {
        $achievement->delete();
    }

    /**
     * @param int $id
     * @return Achievement
     */
    public function getAchievementByIdWithTrashed(int $id): Achievement
    {
        return $this->model->withTrashed()->findOrFail($id);
    }

    /**
     * @param Achievement $record
     * @return Achievement
     */
    public function restore(Achievement $record): Achievement
    {
        $record->restore();

        return $this->getAchievementById($record->id);
    }
}
