<?php

namespace App\Repositories\Implementation\User;

use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\Models\UserProgress;
use App\Repositories\Contracts\User\UserProgressRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Relationship;
use Illuminate\Pagination\LengthAwarePaginator;

class UserProgressRepository implements UserProgressRepositoryInterface
{
    private UserProgress $userProgressModel;
    private const RELATIONS = ['user', 'lesson'];
    public function __construct(UserProgress $userProgressModel){
        $this->userProgressModel = $userProgressModel;
    }

    public function getUserProgresses(UserProgressRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->userProgressModel
            ->with(self::RELATIONS)
            ->when($dto->user_id, function ($query) use ($dto) {
                if (is_array($dto->user_id)) {
                    $query->whereIn('user_id', $dto->user_id);
                } else {
                    $query->where('user_id', $dto->user_id);
                }
            })
            ->when($dto->customer_id, function ($query) use ($dto) {
                $query->whereHas('user', function ($q) use ($dto) {
                    if (is_array($dto->customer_id)){
                        $q->whereIn('users.customer_id', $dto->customer_id);
                    } else {
                        $q->where('users.customer_id', $dto->customer_id);
                    }
                });
            })
            ->when($dto->tenant_id, function ($query) use ($dto) {
                $query->whereHas('user', function ($q) use ($dto) {
                    if (is_array($dto->tenant_id)){
                        $q->whereIn('users.tenant_id', $dto->tenant_id);
                    } else {
                        $q->where('users.tenant_id', $dto->tenant_id);
                    }
                });
            })
            ->when($dto->course_id, function ($query) use ($dto){
                $query->whereHas('lesson', function ($q) use ($dto){
                    $q->whereHas('node', function ($q) use ($dto){
                        $q->whereHas('course', function ($q) use ($dto){
                            $q->withTrashed();
                            if (is_array($dto->course_id)){
                                $q->whereIn('courses.id', $dto->course_id);
                            } else {
                                $q->where('courses.id', $dto->course_id);
                            }
                        });
                    });
                });
            })
            ->when($dto->node_id, function ($query) use ($dto){
                $query->whereHas('lesson', function ($q) use ($dto){
                    $q->whereHas('node', function ($q) use ($dto){
                        if (is_array($dto->node_id)){
                            $q->whereIn('nodes.id', $dto->node_id);
                        } else {
                            $q->where('nodes.id', $dto->node_id);
                        }
                    });
                });
            })
            ->when($dto->lesson_id, function ($query) use ($dto) {
                if(is_array($dto->lesson_id)) {
                    $query->whereIn('lesson_id', $dto->lesson_id);
                } else {
                    $query->where('lesson_id', $dto->lesson_id);
                }
            })
            ->when($dto->is_completed, function ($query) use ($dto) {
                $query->where('is_completed', $dto->is_completed);
            })
            ->when($dto->only_not_completed_courses, function ($query) {
                $query->whereHas('lesson.node.course.users', function ($q) {
                    $q->whereColumn('user_has_courses.user_id', 'user_progress.user_id')
                        ->whereNull('user_has_courses.completed_at');
                });
            })
            ->when($dto->completed_at, function ($query) use ($dto) {
                $query->whereBetween('completed_at', $dto->completed_at);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getUserProgressById(int $id): UserProgress
    {
        return $this->userProgressModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(UserProgressRepositoryDTO $dto): UserProgress
    {
        // A coluna é NOT NULL: o DTO traz null quando o campo não foi enviado.
        $data = $dto->toArray();
        $data['is_completed'] ??= false;

        return $this->userProgressModel->create($data)->load(self::RELATIONS);
    }

    public function update(UserProgressRepositoryDTO $dto, UserProgress $userProgress): UserProgress
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $userProgress->{$dbColumn} = $dbValue;
        }
        $userProgress->save();
        return $userProgress->load(self::RELATIONS);
    }

    public function delete(UserProgress $userProgress): void
    {
        $userProgress->delete();
    }

    /**
     * @param int $id
     * @return UserProgress
     */
    public function getUserProgressByIdWithTrashed(int $id): UserProgress
    {
        return $this->userProgressModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param UserProgress $record
     * @return UserProgress
     */
    public function restore(UserProgress $record): UserProgress
    {
        $record->restore();

        return $this->getUserProgressById($record->id);
    }
}
