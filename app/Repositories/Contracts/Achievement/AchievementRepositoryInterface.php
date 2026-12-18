<?php

namespace App\Repositories\Contracts\Achievement;

use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Models\Achievement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AchievementRepositoryInterface
{
    public function getAchievements(AchievementRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getAchievementById(int $id): Achievement;
    public function create(AchievementRepositoryDTO $dto): Achievement;
    public function update(AchievementRepositoryDTO $dto, Achievement $achievement): Achievement;
    public function syncAchievementUsers(UserAchievementRepositoryDTO $dto, Achievement $achievement): Achievement;
    public function delete(Achievement $achievement): void;
    public function getAchievementByIdWithTrashed(int $id): Achievement;
    public function restore(Achievement $record): Achievement;
}
