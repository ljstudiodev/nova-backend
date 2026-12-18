<?php

namespace App\Repositories\Contracts\Achievement;

use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AchievementCriteriaRepositoryInterface
{
    public function getAchievementCriteria(AchievementCriteriaRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getAchievementCriteriaById(int $id): AchievementCriteria;
    public function create(AchievementCriteriaRepositoryDTO $dto): AchievementCriteria;
    public function update(AchievementCriteriaRepositoryDTO $dto, AchievementCriteria $achievementCriteria): AchievementCriteria;
    public function delete(AchievementCriteria $achievementCriteria): void;
    public function addUserAchievement(UserAchievementRepositoryDTO $dto, Achievement $achievement): void;
    public function getAchievementCriteriaByIdWithTrashed(int $id): AchievementCriteria;
    public function restore(AchievementCriteria $record): AchievementCriteria;
}
