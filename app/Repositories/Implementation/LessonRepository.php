<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\Models\Lesson;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Traits\ScopesByInstructor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LessonRepository implements LessonRepositoryInterface
{
    use ScopesByInstructor;

    private Lesson $lessonModel;
    private const RELATIONS = ['node.course.instructor', 'attachments'];
    public function __construct(Lesson $lesson){
        $this->lessonModel = $lesson;
    }

    /**
     * @param LessonRepositoryDTO $dto
     * @return Lesson
     */
    public function create(LessonRepositoryDTO $dto): Lesson
    {
        return $this->lessonModel->create($dto->toArray())->load(self::RELATIONS);
    }

    /**
     * @param LessonRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getLessons(LessonRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->lessonModel
            ->with(self::RELATIONS)
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%$dto->name%");
            })
            ->when($dto->node_id, function ($query) use ($dto) {
                if (is_array($dto->node_id)) {
                    $query->whereIn('node_id', $dto->node_id);
                } else {
                    $query->where('node_id', $dto->node_id);
                }
            })
            ->tap(fn ($query) => $this->scopeByInstructor($query, 'node.course.instructor', $dto->tenant_id, $dto->customer_id, $dto->content_visibility))
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'order', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param LessonRepositoryDTO $dto
     * @return Lesson
     */
    public function getLessonById(int $id): Lesson
    {
        return $this->lessonModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function showLessonById(LessonRepositoryDTO $dto, int $id): Lesson
    {
        return $this->lessonModel
            ->with(self::RELATIONS)
            ->tap(fn ($query) => $this->scopeByInstructor($query, 'node.course.instructor', $dto->tenant_id, $dto->customer_id, $dto->content_visibility))
            ->findOrFail($id);
    }

    /**
     * @param LessonRepositoryDTO $dto
     * @param Lesson $lesson
     * @return Lesson
     */
    public function update(LessonRepositoryDTO $dto, Lesson $lesson): Lesson
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $lesson->{$dbColumn} = $dbValue;
        }
        $lesson->save();
        return $lesson->load(self::RELATIONS);
    }

    /**
     * @param Lesson $lesson
     * @return void
     */
    public function delete(Lesson $lesson): void
    {
        $lesson->delete();
    }

    /**
     * @param Lesson $lesson
     * @return void
     */
    public function deleteAttachments(Lesson $lesson): void{
        $lesson->attachments()->delete();
    }

    /**
     * Anexos da aula (não apagados) cujo id está na lista.
     *
     * @param Lesson $lesson
     * @param array $ids
     * @return Collection
     */
    public function getAttachmentsByIds(Lesson $lesson, array $ids): Collection{
        return $lesson->attachments()->whereIn('id', $ids)->get();
    }

    /**
     * @param int $nodeId
     * @param int $oldOrder
     * @param int $newOrder
     * @return void
     */
    public function syncOrderLessonsOnUpdate(int $nodeId, int $oldOrder, int $newOrder): void
    {
        if ($oldOrder < $newOrder) {

            Lesson::where('node_id', $nodeId)
                ->where('order', '>', $oldOrder)
                ->where('order', '<=', $newOrder)
                ->decrement('order');
        } else {

            Lesson::where('node_id', $nodeId)
                ->where('order', '>=', $newOrder)
                ->where('order', '<', $oldOrder)
                ->increment('order');
        }
    }

    public function decrementLessonOrder(int $nodeId, int $deletedOrder): void{
        Lesson::where('node_id', $nodeId)
            ->where('order', '>', $deletedOrder)
            ->decrement('order');
    }

    /**
     * @param int $id
     * @return Lesson
     */
    public function getLessonByIdWithTrashed(int $id): Lesson
    {
        return $this->lessonModel->withTrashed()->findOrFail($id);
    }

    public function findLessonByIdWithTrashed(int $id): ?Lesson
    {
        return $this->lessonModel->withTrashed()->find($id);
    }

    /**
     * Restaura a aula no fim da lista do node (as irmas ativas ja tiveram a ordem fechada no delete)
     * e restaura os anexos que foram inativados junto com ela.
     *
     * @param Lesson $record
     * @return Lesson
     */
    public function restore(Lesson $record): Lesson
    {
        $record->order = (Lesson::where('node_id', $record->node_id)->max('order') ?? 0) + 1;
        $record->restore();
        $record->attachments()->onlyTrashed()->restore();

        return $this->getLessonById($record->id);
    }
}
