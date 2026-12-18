<?php

namespace App\Services\Contracts;

use App\DTO\Service\EntityServiceDTO;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface EntityServiceInterface
{
    public function list(EntityServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function create(EntityServiceDTO $dtoService): Entity;
    public function show(int $id): Entity;
    public function update(EntityServiceDTO $dtoService, Int $id): Entity;
    public function delete(int $id): void;
    public function restore(int $id): Entity;
}
