<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\NodeRepositoryDTO;
use App\Models\Node;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface NodeRepositoryInterface
{
    public function create(NodeRepositoryDTO $dto): Node;
    public function getNodes(NodeRepositoryDTO $dto): LengthAwarePaginator|Collection;
    public function getNodeById(int $id): Node;
    public function showNodeById(NodeRepositoryDTO $dto, int $id): Node;
    public function update(NodeRepositoryDTO $dto, Node $node): Node;
    public function delete(Node $node): void;
    public function syncOrderNodesOnUpdate(int $courseId, int $oldOrder, int $newOrder): void;
    public function getNodeByIdWithTrashed(int $id): Node;
    public function restore(Node $record): Node;
}
