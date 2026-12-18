<?php

namespace App\Services\Contracts\Achievement;

use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\Models\Achievement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AchievementServiceInterface
{
    public function list(AchievementServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Achievement;
    public function create(AchievementServiceDTO $dtoService): Achievement;
    public function update(AchievementServiceDTO $dtoService, int $id): Achievement;
    public function updateSeenAt(AchievementServiceDTO $dtoService, int $id): Achievement;
    public function delete(int $id): void;
    public function restore(int $id): Achievement;
}
