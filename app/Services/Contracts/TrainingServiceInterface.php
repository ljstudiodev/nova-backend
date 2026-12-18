<?php

namespace App\Services\Contracts;

use App\DTO\Service\TrainingServiceDTO;
use App\Models\Training;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TrainingServiceInterface
{
    public function list(TrainingServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(int $id): Training;
    public function create(TrainingServiceDTO $dtoService): Training;
    public function update(TrainingServiceDTO $dtoService, int $id): Training;
    public function delete(int $id): void;
    public function restore(int $id): Training;
}
