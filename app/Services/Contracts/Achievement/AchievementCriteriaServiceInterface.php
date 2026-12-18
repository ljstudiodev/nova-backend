<?php

namespace App\Services\Contracts\Achievement;

use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Models\AchievementCriteria;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AchievementCriteriaServiceInterface
{
    public function list(AchievementCriteriaServiceDTO $dtoService): LengthAwarePaginator|Collection;
    public function show(int $id): AchievementCriteria;
    public function create(AchievementCriteriaServiceDTO $dtoService): AchievementCriteria;
    public function update(AchievementCriteriaServiceDTO $dtoService, int $id): AchievementCriteria;
    public function delete(int $id): void;
    public function addUserAchievement(UserAchievementServiceDTO $dtoService): void;
    public function restore(int $id): AchievementCriteria;
}
