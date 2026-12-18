<?php

namespace App\Actions\Contracts;

use App\DTO\Service\User\UserAchievementProgressServiceDTO;
use Illuminate\Support\Collection;

interface AchievementProgressActionInterface
{
    public function execute(UserAchievementProgressServiceDTO $dtoService): Collection;
}
