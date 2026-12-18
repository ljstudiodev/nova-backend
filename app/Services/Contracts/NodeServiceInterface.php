<?php

namespace App\Services\Contracts;

use App\DTO\Service\NodeServiceDTO;
use App\Models\Node;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface NodeServiceInterface
{
    public function list(NodeServiceDTO $dtoService): Collection|LengthAwarePaginator;
    public function show(NodeServiceDTO $dtoService, int $id): Node;
    public function create(NodeServiceDTO $dtoService): Node;
    public function update(NodeServiceDTO $dtoService, int $id): Node;
    public function delete(int $id): void;
    public function restore(int $id): Node;
}
