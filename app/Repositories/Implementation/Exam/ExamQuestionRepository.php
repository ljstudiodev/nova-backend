<?php

namespace App\Repositories\Implementation\Exam;

use App\DTO\Repository\Exam\ExamQuestionRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\ExamQuestion;
use App\Repositories\Contracts\Exam\ExamQuestionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ExamQuestionRepository implements ExamQuestionRepositoryInterface
{
    private ExamQuestion $examQuestionModel;
    private const RELATIONS = ['exam'];
    public function __construct(ExamQuestion $examQuestionModel)
    {
        $this->examQuestionModel = $examQuestionModel;
    }

    public function getExamQuestions(ExamQuestionRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->examQuestionModel
            ->with(self::RELATIONS)
            ->when($dto->exam_id, function ($query) use ($dto) {
                if (is_array($dto->exam_id)) {
                    $query->whereIn('exam_id', $dto->exam_id);
                } else {
                    $query->where('exam_id', $dto->exam_id);
                }
            })
            ->when($dto->question, function ($query) use ($dto) {
                $query->where('question', 'LIKE', "%$dto->question%");
            })
            ->when($dto->question_type, function ($query) use ($dto) {
                $query->where('question_type', $dto->question_type->value);
            })
            ->when($dto->options, function ($query) use ($dto) {
                $filter = json_encode($dto->options);
                $query->where('options', 'LIKE', "%$filter%");
            })
            ->when($dto->correct_answer, function ($query) use ($dto) {
                $query->where('correct_answer', json_encode($dto->correct_answer));
            })
            ->when($dto->score, function ($query) use ($dto) {
                $query->whereBetween('score', $dto->score);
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

    public function getExamQuestionById(int $id): ExamQuestion
    {
        return $this->examQuestionModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    public function create(ExamQuestionRepositoryDTO $dto): ExamQuestion
    {
        return $this->examQuestionModel->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(ExamQuestionRepositoryDTO $dto, ExamQuestion $examQuestion): ExamQuestion
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $examQuestion->{$dbColumn} = $dbValue;
        }
        $examQuestion->save();
        return $examQuestion->load(self::RELATIONS);

    }

    public function delete(ExamQuestion $examQuestion): void
    {
        $examQuestion->delete();
    }

    /**
     * @param int $id
     * @return ExamQuestion
     */
    public function getExamQuestionByIdWithTrashed(int $id): ExamQuestion
    {
        return $this->examQuestionModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param ExamQuestion $record
     * @return ExamQuestion
     */
    public function restore(ExamQuestion $record): ExamQuestion
    {
        $record->restore();

        return $this->getExamQuestionById($record->id);
    }
}
