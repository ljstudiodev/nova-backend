<?php

namespace App\Repositories\Implementation\Exam;

use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\ExamAttempt;
use App\Repositories\Contracts\Exam\ExamAttemptRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ExamAttemptRepository implements ExamAttemptRepositoryInterface
{
    private ExamAttempt $examAttempt;
    private const RELATIONS = ['user', 'exam'];
    public function __construct(ExamAttempt $examAttempt)
    {
        $this->examAttempt = $examAttempt;
    }

    public function getExamAttempts(ExamAttemptRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->examAttempt
            ->with(self::RELATIONS)
            ->when($dto->user_id, function ($query) use ($dto) {
                if(is_array($dto->user_id)){
                    $query->whereIn('user_id', $dto->user_id);
                } else {
                    $query->where('user_id', $dto->user_id);
                }
            })
            ->when($dto->exam_id, function ($query) use ($dto) {
                if (is_array($dto->exam_id)){
                    $query->whereIn('exam_id', $dto->exam_id);
                } else {
                    $query->where('exam_id', $dto->exam_id);
                }
            })
            ->when($dto->attempt_number, function ($query) use ($dto) {
                $query->whereBetWeen('attempt_number', $dto->attempt_number);
            })
            ->when($dto->score, function ($query) use ($dto) {
                $query->whereBetWeen('score', $dto->score);
            })
            ->when($dto->passed, function ($query) use ($dto) {
                $query->where('passed', $dto->passed);
            })
            ->when($dto->started_at, function ($query) use ($dto) {
                $query->whereBetWeen('started_at', $dto->started_at);
            })
            ->when($dto->completed_at, function ($query) use ($dto) {
                $query->whereBetWeen('completed_at', $dto->completed_at);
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

    public function getExamAttemptById(int $id): ExamAttempt
    {
        return $this->examAttempt
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(ExamAttemptRepositoryDTO $dto): ExamAttempt
    {
        return $this->examAttempt->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(ExamAttemptRepositoryDTO $dto, ExamAttempt $examAttempt): ExamAttempt
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $examAttempt->{$dbColumn} = $dbValue;
        }
        $examAttempt->save();
        return $examAttempt->load(self::RELATIONS);

    }

    public function delete(ExamAttempt $examAttempt): void
    {
        $examAttempt->delete();
    }

    /**
     * @param int $id
     * @return ExamAttempt
     */
    public function getExamAttemptByIdWithTrashed(int $id): ExamAttempt
    {
        return $this->examAttempt->withTrashed()->findOrFail($id);
    }

    /**
     * @param ExamAttempt $record
     * @return ExamAttempt
     */
    public function restore(ExamAttempt $record): ExamAttempt
    {
        $record->restore();

        return $this->getExamAttemptById($record->id);
    }
}
