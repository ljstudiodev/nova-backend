<?php

namespace App\Services\Contracts\User;

use App\Actions\Implementation\IsToCompleteCourseAction;
use App\DTO\Service\User\UserProgressServiceDTO;
use App\Models\UserProgress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface UserProgressServiceInterface
{
    public function list(UserProgressServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): UserProgress;
    public function create(UserProgressServiceDTO $dtoService, IsToCompleteCourseAction $action): UserProgress;
    public function update(UserProgressServiceDTO $dtoService, int $id, IsToCompleteCourseAction $action): UserProgress;
    public function delete(int $id): UserProgress;
    public function restore(int $id): UserProgress;
}
