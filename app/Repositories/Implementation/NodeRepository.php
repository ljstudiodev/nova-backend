<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\NodeRepositoryDTO;
use App\Models\Node;
use App\Repositories\Contracts\NodeRepositoryInterface;
use App\Traits\ScopesByInstructor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class NodeRepository implements NodeRepositoryInterface
{
    use ScopesByInstructor;

    private Node $nodeModel;
    private const RELATIONS = ['course', 'examActive', 'exam'];
    public function __construct(Node $node){
        $this->nodeModel = $node;
    }

    /**
     * @param NodeRepositoryDTO $dto
     * @return Node
     */
    public function create(NodeRepositoryDTO $dto): Node{
        return $this->nodeModel->create($dto->toArray())->load(self::RELATIONS);
    }

    /**
     * @param NodeRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getNodes(NodeRepositoryDTO $dto): LengthAwarePaginator|Collection{
        $query = $this->nodeModel
            ->with('course.instructor', 'examActive', 'exam')
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%$dto->name%");
            })
            ->when($dto->course_id, function ($query) use ($dto) {
                if (is_array($dto->course_id)) {
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->tap(fn ($query) => $this->scopeByInstructor($query, 'course.instructor', $dto->tenant_id, $dto->customer_id, $dto->content_visibility))
            ->when($dto->created_at, function ($query) use ($dto) {
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto) {
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'order', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param int $id
     * @return Node|null
     */
    public function getNodeById(int $id): Node{
        return $this->nodeModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function showNodeById(NodeRepositoryDTO $dto, int $id): Node{
        return $this->nodeModel
            ->with(self::RELATIONS)
            ->tap(fn ($query) => $this->scopeByInstructor($query, 'course.instructor', $dto->tenant_id, $dto->customer_id, $dto->content_visibility))
            ->findOrFail($id);
    }

    /**
     * @param NodeRepositoryDTO $dto
     * @param Node $node
     * @return Node
     */
    public function update(NodeRepositoryDTO $dto, Node $node): Node{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $node->{$dbColumn} = $dbValue;
        }
        $node->save();
        return $node->load(self::RELATIONS);
    }

    /**
     * @param Node $node
     * @return void
     */
    public function delete(Node $node): void{
        $node->delete();
    }

    /**
     * @param int $courseId
     * @param int $oldOrder
     * @param int $newOrder
     * @return void
     */
    public function syncOrderNodesOnUpdate(int $courseId, int $oldOrder, int $newOrder): void
    {
        if ($oldOrder < $newOrder) {

            Node::where('course_id', $courseId)
                ->where('order', '>', $oldOrder)
                ->where('order', '<=', $newOrder)
                ->decrement('order');
        } else {

            Node::where('course_id', $courseId)
                ->where('order', '>=', $newOrder)
                ->where('order', '<', $oldOrder)
                ->increment('order');
        }
    }

    /**
     * @param int $id
     * @return Node
     */
    public function getNodeByIdWithTrashed(int $id): Node
    {
        return $this->nodeModel->withTrashed()->findOrFail($id);
    }

    /**
     * Restaura o node no fim da lista do curso (os seguintes ja tiveram a ordem fechada no delete).
     *
     * @param Node $record
     * @return Node
     */
    public function restore(Node $record): Node
    {
        $record->order = (Node::where('course_id', $record->course_id)->max('order') ?? 0) + 1;
        $record->restore();

        return $this->getNodeById($record->id);
    }
}
