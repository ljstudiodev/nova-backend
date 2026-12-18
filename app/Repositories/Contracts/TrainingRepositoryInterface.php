<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\TrainingRepositoryDTO;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TrainingRepositoryInterface
{
    public function create(TrainingRepositoryDTO $dto): Training;
    public function getTrainings(TrainingRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getTrainingById(int $id): Training;
    public function update(TrainingRepositoryDTO $dto, Training $training): Training;
    public function delete(Training $training): void;
    public function getUserTrainingsCompleted(User $user): \Illuminate\Support\Collection;
    public function countUserTrainingsCompleted(User $user): int;
    public function getTrainingByIdWithTrashed(int $id): Training;
    public function restore(Training $record): Training;
}
