<?php

namespace App\Repositories\Implementation\Exam;

use App\DTO\Repository\Exam\ExamRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Exam;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ExamRepository implements ExamRepositoryInterface
{
    private Exam $modelExam;
    private const RELATIONS = ['examAttempts.user', 'createdBy.roles', 'node.course', 'course', 'examQuestions'];
    public function __construct(Exam $modelExam)
    {
        $this->modelExam = $modelExam;
    }

    public function getExams(ExamRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->modelExam
            ->with(self::RELATIONS)
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%$dto->name%");
            })
            ->when($dto->description, function ($query) use ($dto) {
                $query->where('description', 'LIKE', "%$dto->description%");
            })
            ->when($dto->created_by, function ($query) use ($dto) {
                if (is_array($dto->created_by)) {
                    $query->whereIn('created_by', $dto->created_by);
                } else {
                    $query->where('created_by', $dto->created_by);
                }
            })
            ->when($dto->node_id, function ($query) use ($dto) {
                if (is_array($dto->node_id)) {
                    $query->whereIn('node_id', $dto->node_id);
                } else {
                    $query->where('node_id', $dto->node_id);
                }
            })
            ->when($dto->course_id, function ($query) use ($dto) {
                if (is_array($dto->course_id)) {
                    $query->whereIn('course_id', $dto->course_id);
                } else {
                    $query->where('course_id', $dto->course_id);
                }
            })
            ->when($dto->duration_minutes, function ($query) use ($dto) {
                $query->whereBetween('duration_minutes', $dto->duration_minutes);
            })
            ->when($dto->passing_score, function ($query) use ($dto) {
                $query->whereBetween('passing_score', $dto->passing_score);
            })
            ->when($dto->max_attempts, function ($query) use ($dto) {
                $query->where('max_attempts', $dto->max_attempts);
            })
            ->when($dto->is_active, function ($query) use($dto){
                $query->where('is_active', $dto->is_active);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? OrderDirection::ASC->value);

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getExamById(int $id): Exam
    {
        return $this->modelExam
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(ExamRepositoryDTO $dto): Exam
    {
       return $this->modelExam->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(ExamRepositoryDTO $dto, Exam $exam): Exam
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $exam->{$dbColumn} = $dbValue;
        }
        $exam->save();
        return $exam->load(self::RELATIONS);
    }

    public function delete(Exam $exam): void
    {
        $exam->delete();
    }

    /**
     * @param int $id
     * @return Exam
     */
    public function getExamByIdWithTrashed(int $id): Exam
    {
        return $this->modelExam->withTrashed()->findOrFail($id);
    }

    /**
     * @param Exam $record
     * @return Exam
     */
    public function restore(Exam $record): Exam
    {
        $record->restore();

        return $this->getExamById($record->id);
    }
}
