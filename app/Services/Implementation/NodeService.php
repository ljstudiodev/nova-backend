<?php

namespace App\Services\Implementation;

use App\DTO\Repository\NodeRepositoryDTO;
use App\DTO\Service\NodeServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Node;
use App\Repositories\Contracts\NodeRepositoryInterface;
use App\Services\Contracts\NodeServiceInterface;
use App\Validators\NodeValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class NodeService implements NodeServiceInterface
{
    private NodeRepositoryInterface $nodeRepository;
    private NodeValidator $nodeValidator;

    public function __construct(NodeRepositoryInterface $nodeRepository, NodeValidator $nodeValidator){
        $this->nodeRepository = $nodeRepository;
        $this->nodeValidator = $nodeValidator;
    }

    /**
     * @param NodeServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
    public function list(NodeServiceDTO $dtoService): Collection|LengthAwarePaginator{
        $this->nodeValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = NodeRepositoryDTO::fromArray($dtoService->toArray());
        return $this->nodeRepository->getNodes($dtoRepository);
    }

    /**
     * @param $id
     * @return Node
     */
    public function show(NodeServiceDTO $dtoService, int $id): Node{
        $this->nodeValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = NodeRepositoryDTO::fromArray($dtoService->toArray());
        return $this->nodeRepository->showNodeById($dtoRepository, $id);
    }

    /**
     * @param NodeServiceDTO $dtoService
     * @return Node
     */
    public function create(NodeServiceDTO $dtoService): Node{
        $this->nodeValidator->validate(CrudRules::CREATE, $dtoService);

        return DB::transaction(function () use ($dtoService) {
            $dtoArray = $dtoService->toArray();


            $maxOrder = Node::where('course_id', $dtoService->course_id)->max('order') ?? 0;
            $dtoArray['order'] = $maxOrder + 1;

            $dtoRepository = NodeRepositoryDTO::fromArray($dtoArray);
            return $this->nodeRepository->create($dtoRepository);
        });
    }

    /**
     * @param NodeServiceDTO $dtoService
     * @param $id
     * @return Node
     */
    public function update(NodeServiceDTO $dtoService, $id): Node{
        $this->nodeValidator->validate(CrudRules::UPDATE, $dtoService, $id);

        return DB::transaction(function () use ($dtoService, $id) {
            $node = $this->nodeRepository->getNodeById($id);
            $oldOrder = $node->order;
            $newOrder = $dtoService->order ?? $oldOrder;


            if ($oldOrder !== $newOrder && $oldOrder !== null && $newOrder !== null) {
                $this->nodeRepository->syncOrderNodesOnUpdate($node->course_id, $oldOrder, $newOrder);
            }

            $dtoRepository = NodeRepositoryDTO::fromArray($dtoService->toUpdateArray());
            return $this->nodeRepository->update($dtoRepository, $node);
        });
    }

    /**
     * @param $id
     * @return void
     */
    public function delete($id): void{
        DB::transaction(function () use ($id) {
            $node = $this->nodeRepository->getNodeById($id);
            $courseId = $node->course_id;
            $deletedOrder = $node->order;

            $this->nodeRepository->delete($node);

            if ($deletedOrder !== null) {
                Node::where('course_id', $courseId)
                    ->where('order', '>', $deletedOrder)
                    ->decrement('order');
            }
        });
    }

    /**
     * @param int $id
     * @return Node
     * @throws ConflictHttpException
     */
    public function restore(int $id): Node
    {
        return DB::transaction(function () use ($id) {
            $node = $this->nodeRepository->getNodeByIdWithTrashed($id);

            if (!$node->trashed()) {
                throw new ConflictHttpException("Node $id is not deleted.");
            }

            if ($node->course()->withTrashed()->first()?->trashed()) {
                throw new ConflictHttpException("Course of node $id is deleted. Restore the course first.");
            }

            return $this->nodeRepository->restore($node);
        });
    }
}
