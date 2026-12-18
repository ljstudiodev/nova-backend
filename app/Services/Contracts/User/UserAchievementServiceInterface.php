<?php

namespace App\Services\Contracts\User;

use App\DTO\Service\User\UserAchievementProgressServiceDTO;
use Illuminate\Support\Collection;

interface UserAchievementServiceInterface
{
    public function progress(UserAchievementProgressServiceDTO $dtoService): Collection;
}
