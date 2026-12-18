<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\ActivityRepositoryDTO;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ActivityRepositoryInterface
{
    public function getActivities(ActivityRepositoryDTO $dto): Collection|LengthAwarePaginator;
    public function create(ActivityRepositoryDTO $dto): Activity;
    public function getUserProgressDaily(int $user_id): \Illuminate\Support\Collection;
}
