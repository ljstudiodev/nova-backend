<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\TrainingRepositoryDTO;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Contracts\TrainingRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TrainingRepository implements TrainingRepositoryInterface
{
    private Training $trainingModel;
    private const RELATIONS = ['entity'];
    public function __construct(Training $training){
        $this->trainingModel = $training;
    }

    /**
     * @param TrainingRepositoryDTO $dto
     * @return Training
     */
    public function create(TrainingRepositoryDTO $dto): Training
    {
        return $this->trainingModel->create($dto->toArray())->load(self::RELATIONS);
    }

    /**
     * @param TrainingRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getTrainings(TrainingRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->trainingModel
            ->with(self::RELATIONS)
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%$dto->name%");
            })
            ->when($dto->training_type, function ($query) use ($dto) {
                if (is_array($dto->training_type)) {
                    $query->whereIn('training_type', $dto->training_type);
                } else {
                    $query->where('training_type', $dto->training_type);
                }
            })
            ->when($dto->entity_id, function ($query) use ($dto) {
                if (is_array($dto->entity_id)) {
                    $query->whereIn('entity_id', $dto->entity_id);
                } else {
                    $query->where('entity_id', $dto->entity_id);
                }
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

    /**
     * @param int $id
     * @return Training|null
     */
    public function getTrainingById(int $id): Training
    {
        return $this->trainingModel->with(self::RELATIONS)->findOrFail($id);
    }

    /**
     * @param TrainingRepositoryDTO $dto
     * @param Training $training
     * @return Training
     */
    public function update(TrainingRepositoryDTO $dto, Training $training): Training{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $training->{$dbColumn} = $dbValue;
        }
        $training->save();
        return $training->load(self::RELATIONS);
    }

    /**
     * @param Training $training
     * @return void
     */
    public function delete(Training $training): void{
        $training->delete();
    }

    public function getUserTrainingsCompleted(User $user): \Illuminate\Support\Collection
    {
        $completedCourseIds = $user->courses()
            ->wherePivotNotNull('completed_at')
            ->pluck('courses.id');

        return Training::whereHas('courses')
            ->whereDoesntHave('courses', function ($query) use ($completedCourseIds) {
                $query->whereNotIn('courses.id', $completedCourseIds);
            })
            ->get();
    }

    public function countUserTrainingsCompleted(User $user): int
    {
        $completedCourseIds = $user->courses()
            ->wherePivotNotNull('completed_at')
            ->pluck('courses.id');

        return Training::whereHas('courses')
            ->whereDoesntHave('courses', function ($query) use ($completedCourseIds) {
                $query->whereNotIn('courses.id', $completedCourseIds);
            })
            ->count();
    }

    /**
     * @param int $id
     * @return Training
     */
    public function getTrainingByIdWithTrashed(int $id): Training
    {
        return $this->trainingModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Training $record
     * @return Training
     */
    public function restore(Training $record): Training
    {
        $record->restore();

        return $this->getTrainingById($record->id);
    }
}
