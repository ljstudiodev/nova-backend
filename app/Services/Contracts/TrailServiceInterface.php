<?php

namespace App\Services\Contracts;

use App\DTO\Service\TrailServiceDTO;
use App\Models\Trail;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TrailServiceInterface
{
    public function list(TrailServiceDTO $dtoService): \Illuminate\Database\Eloquent\Collection|LengthAwarePaginator;
    public function create(TrailServiceDTO $dtoService): Trail;
    public function show(int $id): Trail;
    public function update(TrailServiceDTO $dtoService, Int $id): Trail;
    public function delete(int $id): void;
    public function setTrailCompleted(\Illuminate\Database\Eloquent\Collection $trails, Collection $completeIds): void;
    public function restore(int $id): Trail;
}
